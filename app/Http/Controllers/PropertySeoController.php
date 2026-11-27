<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\User;
use App\Services\PropertyLocations;
use Illuminate\Http\Request;

class PropertySeoController extends Controller
{
    public function location(Request $request, string $transaction, string $region)
    {
        abort_unless(array_key_exists($region, PropertyLocations::REGIONS), 404);
        $request->validate(['page' => 'nullable|integer|min:1']);
        $properties = PropertyLocations::query($transaction, $region)
            ->with(['images', 'agent'])->withCount('views')->latest()->orderByDesc('id')->paginate(10);
        abort_if($properties->currentPage() > $properties->lastPage(), 404);
        $place = ucwords(str_replace('-', ' ', $region));
        $heading = 'Rumah '.($transaction === 'jual' ? 'Dijual' : 'Disewa').' di '.$place;

        return view('properties.location', compact('properties', 'place', 'heading'));
    }

    public function sitemap()
    {
        $pages = max(1, (int) ceil(Property::visible()->count() / 1000));

        return response()->stream(function () use ($pages) {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            for ($page = 1; $page <= $pages; $page++) {
                echo '<sitemap><loc>'.$this->xml(route('sitemap.listings', $page)).'</loc></sitemap>';
            }
            echo '</sitemapindex>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function listings(int $page)
    {
        $pages = max(1, (int) ceil(Property::visible()->count() / 1000));
        abort_unless($page >= 1 && $page <= $pages, 404);

        return response()->stream(function () use ($page) {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
            if ($page === 1) {
                foreach (['home', 'properties.index', 'properties.sell', 'properties.rent', 'agents.index', 'about', 'contact'] as $route) {
                    echo '<url><loc>'.$this->xml(route($route)).'</loc></url>';
                }
                foreach (User::where('role', 'agent')->orderBy('id')->get(['public_id', 'updated_at']) as $agent) {
                    echo '<url><loc>'.$this->xml(route('agents.show', ['agent' => $agent->public_id])).'</loc>';
                    echo '<lastmod>'.$this->xml($agent->updated_at->toAtomString()).'</lastmod></url>';
                }
                foreach (['jual', 'sewa'] as $transaction) {
                    foreach (array_keys(PropertyLocations::REGIONS) as $region) {
                        if (PropertyLocations::query($transaction, $region)->exists()) {
                            echo '<url><loc>'.$this->xml(route('properties.location', [$transaction, $region])).'</loc></url>';
                        }
                    }
                }
            }
            $properties = Property::visible()->with('images')->orderBy('id')->offset(($page - 1) * 1000)->limit(1000)->get();
            foreach ($properties as $property) {
                echo '<url><loc>'.$this->xml(route('properties.show', $property)).'</loc>';
                echo '<lastmod>'.$this->xml($property->updated_at->toAtomString()).'</lastmod>';
                foreach ($property->images->take(5) as $image) {
                    echo '<image:image><image:loc>'.$this->xml($image->url).'</image:loc></image:image>';
                }
                echo '</url>';
            }
            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        return response("User-agent: *\nAllow: /\nSitemap: ".route('sitemap')."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
