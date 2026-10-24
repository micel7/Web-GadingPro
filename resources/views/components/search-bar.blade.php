<x-mobile-filter-search :action="route('properties.index')" />
<section
    class="panel shared-search-filter desktop-search-filter"
    aria-label="Cari properti"
>
    <x-filter :action="route('properties.index')" />
</section>
