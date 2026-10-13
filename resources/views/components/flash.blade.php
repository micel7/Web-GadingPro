@if (session('success'))
    <div class="container">
        <div
            class="flash success"
            role="status"
        >{{ session('success') }}</div>
    </div>
    @endif @if ($errors->any())
        <div class="container">
            <div
                class="flash error"
                role="alert"
            ><strong>Periksa kembali data Anda.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
