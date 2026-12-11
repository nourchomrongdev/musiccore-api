<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        $data = json_decode(Setting::getValue('about_us_data', '{}'), true);
        if (! is_array($data)) {
            $data = [];
        }

        $sections = array_map(function ($section) {
            if (! is_array($section)) {
                return ['title' => '', 'subtitle' => '', 'subtitle_content' => '', 'content' => ''];
            }

            return [
                'title' => $section['title'] ?? '',
                'subtitle' => $section['subtitle'] ?? '',
                'subtitle_content' => $section['subtitle_content'] ?? '',
                'content' => $section['content'] ?? '',
            ];
        }, $data['sections'] ?? []);

        if (empty($sections)) {
            $legacy = Setting::getValue('about_us', '');
            if ($legacy !== '') {
                $sections = [
                    ['title' => 'About Us', 'subtitle' => '', 'subtitle_content' => '', 'content' => $legacy],
                ];
            }
        }

        return view('about', [
            'pageTitle' => $data['title'] ?? '',
            'pageSubtitle' => $data['subtitle'] ?? '',
            'sections' => $sections,
        ]);
    }

    public function api(Request $request)
    {
        $locale = $request->header('Accept-Language', 'en');
        // Try to get localized data first, e.g., about_us_data_km or about_us_data_en
        $dataKey = $locale === 'en' ? 'about_us_data' : "about_us_data_$locale";

        $json = Setting::getValue($dataKey);
        if (!$json && $locale !== 'en') {
            // Fallback to English
            $json = Setting::getValue('about_us_data', '{}');
        } else if (!$json) {
            $json = '{}';
        }

        $data = json_decode($json, true);
        if (! is_array($data)) {
            $data = [];
        }

        $sections = array_map(function ($section) {
            if (! is_array($section)) {
                return ['heading' => '', 'title' => '', 'subtitle' => '', 'subtitle_content' => '', 'content' => ''];
            }

            return [
                'heading' => $section['title'] ?? $section['heading'] ?? '',
                'title' => $section['title'] ?? '',
                'subtitle' => $section['subtitle'] ?? '',
                'subtitle_content' => $section['subtitle_content'] ?? '',
                'content' => $section['content'] ?? '',
            ];
        }, $data['sections'] ?? []);

        if (empty($sections)) {
            $legacy = Setting::getValue('about_us', '');
            if ($legacy !== '') {
                $sections = [
                    ['heading' => 'About Us', 'title' => 'About Us', 'subtitle' => '', 'subtitle_content' => '', 'content' => $legacy],
                ];
            }
        }

        return response()->json([
            'header' => $data['header'] ?? $data['title'] ?? '',
            'subheader' => $data['subheader'] ?? $data['subtitle'] ?? '',
            'pageTitle' => $data['header'] ?? $data['title'] ?? '',
            'pageSubtitle' => $data['subheader'] ?? $data['subtitle'] ?? '',
            'sections' => $sections,
        ]);
    }
}
