<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RewardPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → VIP & Loyalty → Reward partners.
 * The loyalty programmes offered in the guest "Select your rewards program" modal.
 */
class RewardPartnerController extends Controller
{
    public function index(): View
    {
        return view('admin.rewards.partners', [
            'partners'   => RewardPartner::query()->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => RewardPartner::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $this->uniqueCode($data['name']);
        $data['sort_order'] ??= (int) RewardPartner::max('sort_order') + 1;
        $data['logo_path'] = $this->storeLogo($request);

        RewardPartner::create($data);

        return back()->with('success', "\"{$data['name']}\" added. Guests can now link it.");
    }

    public function update(Request $request, RewardPartner $partner): RedirectResponse
    {
        $data = $this->validated($request, $partner);

        if ($request->boolean('remove_logo') || $request->hasFile('logo')) {
            $this->deleteLogo($partner);
            $data['logo_path'] = $this->storeLogo($request);
        }

        $partner->update($data);

        return back()->with('success', "\"{$partner->name}\" saved.");
    }

    public function destroy(RewardPartner $partner): RedirectResponse
    {
        $this->deleteLogo($partner);
        $partner->delete();

        // Guests who linked it keep their saved membership number; it is just no longer offered.
        return back()->with('success', "\"{$partner->name}\" removed from the rewards list.");
    }

    private function validated(Request $request, ?RewardPartner $partner = null): array
    {
        $data = $request->validate([
            'name'           => [
                'required', 'string', 'max:120',
                Rule::unique('reward_partners', 'name')->ignore($partner?->id),
            ],
            'category'       => ['required', Rule::in(array_keys(RewardPartner::CATEGORIES))],
            'subtitle'       => 'nullable|string|max:120',
            'rate_text'      => 'nullable|string|max:120',
            'id_label'       => 'nullable|string|max:120',
            'id_placeholder' => 'nullable|string|max:160',
            'sort_order'     => 'nullable|integer|min:0|max:100000',
            // No SVG: an uploaded SVG can carry script.
            'logo'           => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'name.unique' => 'A reward partner with this name already exists.',
        ]);

        unset($data['logo']);
        $data['name'] = trim(preg_replace('/\s+/u', ' ', $data['name']));
        $data['is_active'] = $request->boolean('is_active');
        foreach (['subtitle', 'rate_text', 'id_label', 'id_placeholder'] as $field) {
            $data[$field] = isset($data[$field]) ? trim($data[$field]) ?: null : null;
        }

        return $data;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'partner';
        $code = $base;
        for ($i = 2; $code === RewardPartner::PRIME_CODE || RewardPartner::where('code', $code)->exists(); $i++) {
            $code = $base . '_' . $i;
        }

        return $code;
    }

    private function storeLogo(Request $request): ?string
    {
        return $request->hasFile('logo') ? $request->file('logo')->store('reward-partners', 'public') : null;
    }

    private function deleteLogo(RewardPartner $partner): void
    {
        if ($partner->logo_path) {
            Storage::disk('public')->delete($partner->logo_path);
        }
    }
}
