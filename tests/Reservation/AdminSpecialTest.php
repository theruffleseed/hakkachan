<?php

namespace App\Tests\Reservation;

use App\Entity\SpecialDate;
use App\Reservation\SeatingCalendar;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Admin special dates: extra seatings outside the Fri/Sat schedule (a one-off
 * Thursday) that show up on /reserve like any other night.
 */
class AdminSpecialTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient(server: [
            'PHP_AUTH_USER' => 'stevie',
            'PHP_AUTH_PW' => 'intasek1967',
        ]);
        $this->em = self::getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schema = new SchemaTool($this->em);
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
    }

    public function testAdminCanOpenAndRemoveAThursday(): void
    {
        $thursday = $this->bookableThursday();
        $ymd = $thursday->format('Y-m-d');

        $this->client->request('POST', '/admin/special', [
            '_csrf_token' => $this->adminCsrfToken(),
            'date' => $ymd,
        ]);
        self::assertResponseRedirects('/admin/special');
        self::assertNotNull($this->findSpecial($ymd));

        $crawler = $this->client->request('GET', '/reserve');
        self::assertResponseIsSuccessful();
        $option = $crawler->filter(sprintf('select[name="date"] option[value="%s"]', $ymd));
        self::assertSame(1, $option->count());
        self::assertNull($option->attr('disabled'));
        self::assertStringNotContainsString('(Closed)', $option->text());

        $this->client->request('POST', "/admin/special/{$ymd}/delete", [
            '_csrf_token' => $this->adminCsrfToken(),
        ]);
        self::assertResponseRedirects('/admin/special');
        self::assertNull($this->findSpecial($ymd));
    }

    public function testPastDatesAreRejected(): void
    {
        $past = (new \DateTimeImmutable('today'))->modify('-1 day')->format('Y-m-d');

        $this->client->request('POST', '/admin/special', [
            '_csrf_token' => $this->adminCsrfToken(),
            'date' => $past,
        ]);
        self::assertResponseRedirects('/admin/special');
        self::assertNull($this->findSpecial($past));
    }

    public function testARegularFridayIsNotDuplicated(): void
    {
        $today = new \DateTimeImmutable('today');
        $friday = null;
        foreach (SeatingCalendar::upcomingDates($today) as $date) {
            if (5 === (int) $date->format('N') && SeatingCalendar::isOpenForBooking($date, $today)) {
                $friday = $date;

                break;
            }
        }
        self::assertNotNull($friday);

        $this->client->request('POST', '/admin/special', [
            '_csrf_token' => $this->adminCsrfToken(),
            'date' => $friday->format('Y-m-d'),
        ]);
        self::assertResponseRedirects('/admin/special');
        self::assertNull($this->findSpecial($friday->format('Y-m-d')));

        $options = $this->client->request('GET', '/reserve')
            ->filter(sprintf('select[name="date"] option[value="%s"]', $friday->format('Y-m-d')));
        self::assertSame(1, $options->count());
    }

    public function testAClosedSpecialDateShowsAsClosedOnReserve(): void
    {
        $thursday = $this->bookableThursday();

        $this->client->request('POST', '/admin/special', [
            '_csrf_token' => $this->adminCsrfToken(),
            'date' => $thursday->format('Y-m-d'),
        ]);

        // The time-off page now accepts a special date, not just Fri/Sat.
        $this->client->request('POST', '/admin/closed', [
            '_csrf_token' => $this->adminCsrfToken(),
            'date' => $thursday->format('Y-m-d'),
        ]);
        self::assertResponseRedirects('/admin/closed');

        $option = $this->client->request('GET', '/reserve')
            ->filter(sprintf('select[name="date"] option[value="%s"]', $thursday->format('Y-m-d')));
        self::assertSame(1, $option->count());
        self::assertStringContainsString('(Closed)', $option->text());
        self::assertNotNull($option->attr('disabled'));
    }

    private function findSpecial(string $ymd): ?SpecialDate
    {
        return $this->em->getRepository(SpecialDate::class)->findOneBy([
            'seatingDate' => new \DateTimeImmutable($ymd),
        ]);
    }

    private function bookableThursday(): \DateTimeImmutable
    {
        // At least a week out, so it is clear of the 2-day cutoff.
        return (new \DateTimeImmutable('today'))->modify('+7 days')->modify('next thursday');
    }

    private function adminCsrfToken(): string
    {
        $crawler = $this->client->request('GET', '/admin/special');
        self::assertResponseIsSuccessful();

        return $crawler->filter('input[name="_csrf_token"]')->first()->attr('value');
    }
}
