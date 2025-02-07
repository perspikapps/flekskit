<!-- SynoPkgHub Module Catalog: The view is only responsible for rendering package data (SRP). -->
@csrf
<h1>SynoPkgHub Package Catalog</h1>

<ul>
    @foreach ($packages as $package)
        <li>
            <strong>Package:</strong> {{ $package['package'] }}<br>
            <strong>Version:</strong> {{ $package['version'] }}<br>
            <strong>Checksum:</strong> {{ $package['checksum'] }}<br>
            <strong>URL:</strong> <a href="{{ $package['url'] }}">Download</a>
        </li>
    @endforeach
</ul>
