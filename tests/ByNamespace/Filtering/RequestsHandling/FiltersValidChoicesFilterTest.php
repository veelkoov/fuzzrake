<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Filtering\RequestsHandling;

use App\Filtering\Filters\HiddenFilter;
use App\Filtering\Filters\PaymentPlansFilter;
use App\Filtering\Filters\StatesFilter;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\RequestsHandling\FiltersValidChoicesFilter;
use App\Repository\CreatorRepository;
use App\Service\DataService;
use App\Species\SpeciesService;
use App\Tests\TestUtils\Cases\FuzzrakeTestCase;
use Exception;
use PHPUnit\Framework\Attributes\Small;
use Veelkoov\Debris\Maps\NullBoolToInt;
use Veelkoov\Debris\Sets\StringSet;

#[Small]
class FiltersValidChoicesFilterTest extends FuzzrakeTestCase
{
    /**
     * @throws Exception
     */
    public function testGetOnlyAllowed(): void
    {
        $subject = new FiltersValidChoicesFilter(
            $this->getDataServiceMock(),
            $this->getSpeciesServiceMock(),
            $this->getPaymentPlansFilterStub(),
            new HiddenFilter(self::getDataServiceStub()),
            new StatesFilter(['Liquid'], self::getDataServiceStub())
        );

        $choices = new FiltersChoices(
            '',
            '',
            StringSet::of('FI', '?', 'UK', '*'),
            StringSet::of('Liquid', '?', 'Solid', '*', '!'),
            StringSet::of('Finnish', 'Czech', '?', 'English', '*'),
            StringSet::of('Toony', '?', '*', 'Yellow', '!'),
            StringSet::of('LED eyes', '?', '*', 'Oven', '!'),
            StringSet::of('Full plantigrade', '?', '*', 'Pancakes', '!'),
            StringSet::of('Standard commissions', '?', 'Waffles', '*'),
            StringSet::of('Pancakes', '!', '-', 'Kettles', '*'),
            StringSet::of('Birds', '?', 'Furniture', '*'),
            StringSet::of('None', 'Not available', 'Available', '?', '*', 'Waffles', ''),
            StringSet::of('.', '?'),
            false, false, false, 1);

        $result = $subject->getOnlyValidChoices($choices);

        self::assertSameItems(['FI', '?'], $result->countries);
        self::assertSameItems(['Liquid', '?', '*'], $result->states);
        self::assertSameItems(['Finnish', 'Czech', '?'], $result->languages);
        self::assertSameItems(['Toony', '?', '*'], $result->styles);
        self::assertSameItems(['LED eyes', '?', '*'], $result->features);
        self::assertSameItems(['Full plantigrade', '?', '*'], $result->products);
        self::assertSameItems(['Standard commissions', '?'], $result->offers);
        self::assertSameItems(['Pancakes', '!', '-'], $result->openFor);
        self::assertSameItems(['Birds', '?'], $result->species);
        self::assertSameItems(['Not available', 'Available', '?'], $result->paymentPlans);
        self::assertSameItems(['.'], $result->hidden);
    }

    private function getPaymentPlansFilterStub(): PaymentPlansFilter
    {
        $creatorRepository = self::createStub(CreatorRepository::class);
        $creatorRepository->method('getActiveOffersPaymentPlansStats')->willReturn(new NullBoolToInt()->set(null, 1)->set(false, 1)->set(true, 1));

        return new PaymentPlansFilter($creatorRepository, self::getDataServiceStub());
    }

    private function getDataServiceMock(): DataService
    {
        $dataServiceMock = $this->createMock(DataService::class);
        $dataServiceMock->expects($this->once())->method('getCountries')->willReturn(StringSet::of('FI'));
        $dataServiceMock->expects($this->once())->method('getOpenFor')->willReturn(StringSet::of('Pancakes', 'Waffles'));
        $dataServiceMock->expects($this->once())->method('getLanguages')->willReturn(StringSet::of('Czech', 'Finnish'));

        return $dataServiceMock;
    }

    private function getSpeciesServiceMock(): SpeciesService
    {
        $speciesServiceMock = $this->createMock(SpeciesService::class);
        $speciesServiceMock->expects($this->once())->method('getValidNames')->willReturn(StringSet::of('Birds'));

        return $speciesServiceMock;
    }
}
