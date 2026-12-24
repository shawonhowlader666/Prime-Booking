<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\ListController;
use App\Models\Folio;
use App\Models\Payroll;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** Every page opens for every kind of hotel, role and language, with data and without. */
class PagesTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    /** @return list<string> every page a signed-in person can open, with real ids filled in */
    private function pages(User $user): array
    {
        $ids = [
            'reservation' => $user->hotel->reservations()->value('id'), 'guest' => $user->hotel->guests()->value('id'),
            'room' => $user->hotel->rooms()->value('id'),
        ];
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods()) || ! in_array('tenant', $route->gatherMiddleware()) || str_starts_with($route->uri(), 'api/') || $route->getName() === 'reservations.quote') {
                continue;
            }
            foreach ($route->parameterNames() === ['list'] ? explode('|', ListController::LISTS) : [null] as $list) {
                $id = match ($route->getName()) {
                    'folio.invoice' => Folio::where('hotel_id', $user->hotel_id)->value('id'),
                    'hrms.payroll.payslip' => Payroll::where('hotel_id', $user->hotel_id)->value('id'),
                    default => $user->id,
                };
                $values = [...$ids, 'id' => $id, 'list' => $list];
                $names = $route->parameterNames();
                if (array_filter($names, fn ($n) => $values[$n] === null) === []) {
                    $pages[] = route($route->getName(), array_intersect_key($values, array_flip($names)), false);
                }
            }
        }

        return $pages;
    }

    #[DataProvider('locales')]
    public function test_every_page_opens_in_a_busy_large_hotel(string $locale): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'owner@sundarban.test')->firstOrFail();
        $pages = $this->pages($owner);
        $this->assertGreaterThan(55, count($pages));

        foreach ($pages as $page) {
            $html = $this->actingAs($owner)->withCookie('pms_locale', $locale)->get($page);
            $this->assertSame(200, $html->status(), $page.' '.($html->exception?->getMessage()));
            $this->assertStringNotContainsString('.html"', $html->content(), $page);
            $this->assertStringContainsString('<html lang="'.$locale.'"', $html->content(), $page);
        }
    }

    public static function locales(): array
    {
        return [['en'], ['bn']];
    }

    public function test_every_page_opens_in_a_brand_new_empty_hotel(): void
    {
        $owner = $this->owner($this->openHotel());
        foreach ($this->pages($owner) as $page) {
            $answer = $this->actingAs($owner)->get($page);
            $this->assertSame(200, $answer->status(), $page.' '.($answer->exception?->getMessage()));
        }
    }

    public function test_each_role_only_sees_links_that_open(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $hotel = User::where('email', 'owner@sundarban.test')->firstOrFail()->hotel;
        foreach (['MANAGER', 'RECEPTIONIST', 'HOUSEKEEPER', 'ACCOUNTANT'] as $role) {
            $user = $this->staff($hotel, $role);
            $home = $this->actingAs($user)->get('/')->assertOk()->content();
            preg_match_all('#href="'.preg_quote(url('/'), '#').'(/[^"\#]*)?"#', $home, $links);
            $this->assertNotEmpty($links[1]);
            foreach (array_unique($links[1]) as $link) {
                if (! preg_match('#\.(css|ico|png)#', $link)) {
                    $this->assertSame(200, $this->actingAs($user)->get($link ?: '/')->status(), "{$role} {$link}");
                }
            }
        }
    }

    public function test_guest_pages_and_error_pages(): void
    {
        foreach (['/login', '/forgot-password', '/reset-password/abc?email=a@b.test', '/support/abc'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/reservations')->assertRedirect('/login');
        $this->get('/nothing-here')->assertNotFound()->assertSee('Page not found');
        foreach (['signup', 'register', 'hotels'] as $gone) {
            $this->get("/{$gone}")->assertNotFound();
        }
    }
}
