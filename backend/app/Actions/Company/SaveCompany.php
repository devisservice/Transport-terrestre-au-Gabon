<?php

namespace App\Actions\Company;

use App\Models\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Crée ou modifie un transporteur et range son logo sur le disque public.
 */
class SaveCompany
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(?Company $company, array $data, ?UploadedFile $logo): Company
    {
        $company ??= new Company(['slug' => $this->uniqueSlug((string) $data['name'])]);
        $previousLogo = $company->exists ? $company->logo_path : null;

        $company->fill($data);

        if ($logo !== null) {
            $company->logo_path = $logo->store('company-logos', 'public') ?: $previousLogo;
        }

        $company->save();

        if ($previousLogo !== null && $previousLogo !== $company->logo_path) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $company->refresh();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'transporteur';
        $slug = $base;

        for ($suffix = 2; Company::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
