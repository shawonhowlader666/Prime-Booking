<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PmsHotel;
use App\Models\PmsPackage;
use App\Services\Pms\HotelAccounts;
use App\Services\Pms\PmsClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super admin: PMS packages, and hotels whose time is running out. */
class PmsSettingController extends Controller
{
    /** Hotels ending within this many days are listed. */
    private const SOON = 15;

    public function index(Request $request, PmsClient $client)
    {
        return view('admin.pms.settings', [
            'tab'        => $request->query('tab') === 'expiry' ? 'expiry' : 'packages',
            'configured' => $client->isConfigured(),
            'packages'   => PmsPackage::withCount(['hotels' => fn ($q) => $q->where('state', '!=', PmsHotel::CLOSED)])->orderBy('monthly_fee')->get(),
            'soon'       => self::SOON,
            'hotels'     => panel_search(PmsHotel::open(), ['name', 'code'])->where(fn ($q) => $q->where('expires_on', '<=', site_today(self::SOON))->orWhereNull('expires_on')->orWhere('subscription_status', 'EXPIRED'))
                ->orderByRaw('expires_on IS NULL')->orderBy('expires_on')->paginate(per_page())->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.pms.package', ['package' => new PmsPackage(['modules' => ['core'], 'menus_off' => [], 'is_active' => true]), 'hotelCount' => 0]);
    }

    public function store(Request $request): RedirectResponse
    {
        $package = PmsPackage::create($this->data($request));
        $this->log('pms_package_created', $package, "PMS package {$package->name} created");

        return $this->done('Package saved.');
    }

    public function edit(PmsPackage $package)
    {
        return view('admin.pms.package', ['package' => $package, 'hotelCount' => $this->hotels($package)->count()]);
    }

    public function update(Request $request, PmsPackage $package, HotelAccounts $accounts): RedirectResponse
    {
        $package->update($this->data($request, $package));
        $this->log('pms_package_changed', $package, "PMS package {$package->name} changed");
        if (! $request->boolean('apply')) {
            return $this->done('Package saved. Hotels that already have it were not changed.');
        }

        [$changed, $failed] = [0, []];
        foreach ($this->hotels($package)->get() as $hotel) {
            try {
                $accounts->update($hotel, ['plan' => $package->name, 'monthly_fee' => $package->monthly_fee, 'modules' => $package->modules, 'menus_off' => $package->menus_off]);
                $changed++;
            } catch (PmsRefused | PmsUnreachable $e) {
                $failed[] = "{$hotel->name}: {$e->getMessage()}";
            }
        }
        $this->log('pms_package_applied', $package, "PMS package {$package->name} given to {$changed} hotel(s), " . count($failed) . ' failed');
        $answer = $this->done("Package saved and given to {$changed} hotel(s).");

        return $failed === [] ? $answer : $answer->with('error', 'Not changed, save again to retry: ' . implode(' | ', array_slice($failed, 0, 10)));
    }

    public function destroy(PmsPackage $package): RedirectResponse
    {
        if ($package->hotels()->exists()) {
            return $this->done(null)->with('error', 'Hotels use this package. Switch it off instead; it then cannot be chosen for new hotels.');
        }
        $package->delete();
        $this->log('pms_package_removed', $package, "PMS package {$package->name} removed");

        return $this->done('Package removed.');
    }

    private function hotels(PmsPackage $package)
    {
        return $package->hotels()->where('state', '!=', PmsHotel::CLOSED);
    }

    private function data(Request $request, ?PmsPackage $package = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:50', Rule::unique('pms_packages')->ignore($package)],
            'description' => 'nullable|string|max:255',
            'monthly_fee' => 'required|numeric|min:0|max:99999999',
            'is_active'   => 'nullable|boolean',
        ] + PmsHotelController::menuRules());

        return PmsPackage::menusFrom($data['modules'], $data['menus'] ?? [])
            + ['is_active' => $request->boolean('is_active')] + collect($data)->except('menus', 'menus_sent')->all();
    }

    private function done(?string $message): RedirectResponse
    {
        $to = redirect()->route('admin.pms.settings');

        return $message ? $to->with('success', $message) : $to;
    }

    private function log(string $action, PmsPackage $package, string $description): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()?->name, 'action' => $action, 'model_type' => 'PmsPackage',
            'model_id' => $package->id, 'description' => mb_substr($description, 0, 250), 'ip_address' => request()->ip(),
        ]);
    }
}
