<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Services\ChannelSync\ICalExporter;
use Illuminate\Http\Response;

class ICalExportController extends Controller
{
    public function show(string $slug, string $token, ICalExporter $exporter): Response
    {
        $property = Property::query()
            ->where('slug', $slug)
            ->where('ical_token', $token)
            ->firstOrFail();

        $ics = $exporter->exportProperty($property);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$property->slug.'.ics"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
