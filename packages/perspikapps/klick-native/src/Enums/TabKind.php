<?php

namespace Perspikapps\KlickNative\Enums;

enum TabKind: string
{
    /** SuperNative screen (Route::native). */
    case Native = 'native';

    /** Regular Laravel route rendered in the WebView. */
    case WebView = 'webview';
}
