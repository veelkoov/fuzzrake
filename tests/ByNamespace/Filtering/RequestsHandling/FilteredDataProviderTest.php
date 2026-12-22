<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Filtering\RequestsHandling;

use App\Filtering\FiltersData\FiltersService;
use App\Filtering\RequestsHandling\FilteredDataProvider;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\Special;
use App\Service\DataService;
use App\Tests\TestUtils\CacheUtils;
use App\Tests\TestUtils\Cases\FuzzrakeKernelTestCase;
use App\Tests\TestUtils\UserCreator;
use App\Utils\Creator\SmartAccessDecorator as Creator;
use App\Utils\Pagination\ItemsPage;
use App\Utils\Parse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Medium;
use Veelkoov\Debris\Sets\StringSet;

#[Medium]
class FilteredDataProviderTest extends FuzzrakeKernelTestCase
{
    private static function getDataServiceStub(): DataService
    {
        $result = self::createStub(DataService::class);
        $result->method('getCreatorDataById')
            ->willReturnCallback(fn (int $id) => new Creator(self::getCreatorRepository()->find($id)));

        return $result;
    }

    public function testWorkingWithMinors(): void
    {
        $a1 = UserCreator::get()->setCreatorId('M000001')->setWorksWithMinors(false);
        $a2 = UserCreator::get()->setCreatorId('M000002')->setWorksWithMinors(true);
        $a3 = UserCreator::get()->setCreatorId('M000003');

        foreach ([$a1, $a2, $a3] as $a) {
            $a->setNsfwSocial(false)->setNsfwWebsite(false)->setDoesNsfw(false);
        }

        self::persistAndFlush($a1, $a2, $a3);

        $subject = new FilteredDataProvider(self::getCreatorRepository(), self::getDataServiceStub(), CacheUtils::getArrayBased(), self::getContainerService(FiltersService::class));

        $result = $subject->getCreatorsPage($this->getChoices(isAdult: false, wantsSfw: false, wantsHidden: false, pageNumber: 1));
        self::assertSame('M000002', self::creatorsListToCreatorIdList($result));

        $result = $subject->getCreatorsPage($this->getChoices(isAdult: false, wantsSfw: true, wantsHidden: false, pageNumber: 1));
        self::assertSame('M000002', self::creatorsListToCreatorIdList($result));
    }

    public function testWantsSfw(): void
    {
        $a1 = UserCreator::get()->setCreatorId('M000001')->setNsfwWebsite(false)->setNsfwSocial(false);
        $a2 = UserCreator::get()->setCreatorId('M000002')->setNsfwWebsite(true)->setNsfwSocial(false);
        $a3 = UserCreator::get()->setCreatorId('M000003')->setNsfwWebsite(false)->setNsfwSocial(true);
        $a4 = UserCreator::get()->setCreatorId('M000004')->setNsfwWebsite(true)->setNsfwSocial(true);
        $a5 = UserCreator::get()->setCreatorId('M000005')->setNsfwWebsite(true);
        $a6 = UserCreator::get()->setCreatorId('M000006')->setNsfwSocial(true);
        $a7 = UserCreator::get()->setCreatorId('M000007');

        self::persistAndFlush($a1, $a2, $a3, $a4, $a5, $a6, $a7);

        $subject = new FilteredDataProvider(self::getCreatorRepository(), self::getDataServiceStub(), CacheUtils::getArrayBased(), self::getContainerService(FiltersService::class));

        $result = $subject->getCreatorsPage($this->getChoices(isAdult: true, wantsSfw: true, wantsHidden: false, pageNumber: 1));
        self::assertSame('M000001', self::creatorsListToCreatorIdList($result));

        $result = $subject->getCreatorsPage($this->getChoices(isAdult: true, wantsSfw: false, wantsHidden: false, pageNumber: 1));
        self::assertSame('M000001, M000002, M000003, M000004, M000005, M000006, M000007', self::creatorsListToCreatorIdList($result));
    }

    /**
     * @return list<array{int, int, int, int, int, int}>
     */
    public static function paginatedResultsDataProvider(): array
    {
        // Page size is 25

        return [
            [0,  1, 1, 1,  0,  0],
            [1,  1, 1, 1,  1,  1],
            [25, 1, 1, 1,  1, 25],
            [26, 1, 1, 2,  1, 25],
            [50, 2, 2, 2, 26, 50],
            [51, 2, 2, 3, 26, 50],
            [51, 3, 3, 3, 51, 51],

            [0, -1, 1, 1,  0,  0],
            [0,  2, 1, 1,  0,  0],
            [26, 3, 2, 2, 26, 26],
            [26, 5, 2, 2, 26, 26],
        ];
    }

    #[DataProvider('paginatedResultsDataProvider')]
    public function testPaginatedResults(int $numberOfCreators, int $pageRequested, int $pageReturned, int $pagesCount,
        int $expectedFirst, int $expectedLast): void
    {
        for ($i = 1; $i <= $numberOfCreators; ++$i) {
            self::persist(UserCreator::get()
                ->setName(sprintf('%03d', $i)) // For sorting
                ->setCity("$i") // For easy number access
            );
        }

        self::flush();

        $subject = new FilteredDataProvider(self::getCreatorRepository(), self::getDataServiceStub(), CacheUtils::getArrayBased(), self::getContainerService(FiltersService::class));

        $input = $this->getChoices(isAdult: true, wantsSfw: false, wantsHidden: true, pageNumber: $pageRequested);

        $result = $subject->getCreatorsPage($input);

        self::assertSame($numberOfCreators, $result->totalItems, "Expected $numberOfCreators creators.");
        self::assertSame($pagesCount, $result->totalPages, "Expected $pagesCount pages.");
        self::assertSame($pageReturned, $result->pageNumber, "Expected page number $pageReturned.");

        $first = Parse::int(array_first($result->items)?->getCity() ?? '0');
        $last = Parse::int(array_last($result->items)?->getCity() ?? '0');

        self::assertSame($expectedFirst, $first);
        self::assertSame($expectedLast, $last);
    }

    /**
     * @param ItemsPage<Creator> $pageData
     */
    private static function creatorsListToCreatorIdList(ItemsPage $pageData): string
    {
        $creatorIds = arr_map($pageData->items, static fn (Creator $creator) => $creator->getCreatorId());

        return implode(', ', arr_sortl($creatorIds));
    }

    private function getChoices(bool $isAdult, bool $wantsSfw, bool $wantsHidden, int $pageNumber): FiltersChoices
    {
        $none = new StringSet()->freeze();
        $hidden = new StringSet($wantsHidden ? [Special::INCLUDE_HIDDEN->getValueForFilter()] : []);

        return new FiltersChoices('', '', $none, $none, $none, $none, $none, $none, $none, $none, $none, $none, $hidden, $isAdult, $wantsSfw, creatorMode: false, pageNumber: $pageNumber);
    }
}
