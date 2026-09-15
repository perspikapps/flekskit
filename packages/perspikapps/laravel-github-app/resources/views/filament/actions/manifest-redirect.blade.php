<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Creating GitHub App…</title>
</head>
<body style="font-family:sans-serif;text-align:center;padding:2em;">
    <p>Redirecting to GitHub to finish creating your App…</p>
    <form id="github-app-manifest-form" action="https://github.com/settings/apps/new?state={{ $state }}" method="post">
        <input type="hidden" name="manifest" value="{{ $manifest }}">
    </form>
    <script>document.getElementById('github-app-manifest-form').submit();</script>
</body>
</html>
