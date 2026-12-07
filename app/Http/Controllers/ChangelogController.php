<?php

namespace App\Http\Controllers;

use App\Support\Changelog;
use App\Support\Version;
use Inertia\Response;

/**
 * The release history read from CHANGELOG.md.
 */
class ChangelogController extends Controller
{
    /**
     * Show every release on file, newest first, with the build the app is running.
     */
    public function index(): Response
    {
        return $this->render(
            'Changelog',
            [
                'releases' => Changelog::releases(),
                'current' => Version::payload(),
            ],
            ['label' => __('messages.changelog.title'), 'icon' => 'tabler:history'],
        );
    }
}
