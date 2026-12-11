<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /**
     * Get list of supported languages
     */
    public function listLanguages()
    {
        $languagesJson = Setting::getValue('languages');
        $languages = $languagesJson ? json_decode($languagesJson, true) : [];

        // If empty, we wait for admin to add or app to sync
        return response()->json($languages);
    }

    /**
     * Get translations for a specific locale
     */
    public function getTranslations($locale)
    {
        $translationsJson = Setting::getValue("translations_$locale");
        $translations = $translationsJson ? json_decode($translationsJson, true) : new \stdClass();

        return response()->json($translations);
    }

    /**
     * Sync keys from mobile app to backend
     * This saves the "master template" of keys and their default values (from AppTranslations)
     */
    public function syncTranslations(Request $request)
    {
        $locale = $request->input('locale', 'en'); // The app usually sends 'en' as the key source
        $newKeys = $request->input('keys', []);

        if (empty($newKeys)) {
            return response()->json(['success' => false, 'message' => 'No keys provided'], 400);
        }

        // Store the master template of keys
        Setting::setValue("translation_master_keys", json_encode($newKeys));

        // Also update the specific locale if it doesn't have these keys yet
        $currentJson = Setting::getValue("translations_$locale");
        $currentTranslations = $currentJson ? json_decode($currentJson, true) : [];

        $updated = false;
        foreach ($newKeys as $key => $value) {
            if (!isset($currentTranslations[$key])) {
                $currentTranslations[$key] = $value;
                $updated = true;
            }
        }

        if ($updated) {
            Setting::setValue("translations_$locale", json_encode($currentTranslations));
        }

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'total_keys' => count($newKeys)
        ]);
    }

    /**
     * Update full translation map for a locale
     */
    public function updateTranslations(Request $request, $locale)
    {
        $translations = $request->input('translations', []);
        Setting::setValue("translations_$locale", json_encode($translations));
        return response()->json(['success' => true]);
    }

    /**
     * Add or update languages list
     */
    public function updateLanguages(Request $request)
    {
        $languages = $request->input('languages', []);
        Setting::setValue('languages', json_encode($languages));
        return response()->json(['success' => true]);
    }
}
