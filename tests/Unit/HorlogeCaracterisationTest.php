<?php
declare(strict_types=1);

namespace Serval\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Serval\AcademicYear;
use Serval\Report\OfficialReportService;
use Serval\Tests\Support\HorlogeFixe;

/** Ce qui dépend de la date du jour, testé avec une horloge arrêtée. */
final class HorlogeCaracterisationTest extends TestCase
{
    public function testAnneeEnCoursAvantLePremierSeptembre(): void
    {
        $this->assertSame('2024-2025', AcademicYear::current(new HorlogeFixe('2025-08-31 23:59:59')));
    }

    public function testAnneeEnCoursBasculeLePremierSeptembre(): void
    {
        $this->assertSame('2025-2026', AcademicYear::current(new HorlogeFixe('2025-09-01 00:00:00')));
    }

    public function testDateArreteParDefautDernierJourDuMoisPrecedent(): void
    {
        $service = new OfficialReportService(new \PDO('sqlite::memory:'));

        $this->assertSame('2025-11-30', $service->dateArreteParDefaut(new HorlogeFixe('2025-12-01 00:05:00')));
    }
}
