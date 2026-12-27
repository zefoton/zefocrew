@include('errors.layout', [
    'code' => '500',
    'title' => 'Kesalahan Internal Server',
    'message' => 'Terjadi kesalahan pada pemrosesan server. Cek log ZefoCrew untuk detail lebih lanjut.',
])
