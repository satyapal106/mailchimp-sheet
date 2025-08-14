<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Subscribe to Newsletter</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <!-- Alerts -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-white border-0 p-4">
                        <h1 class="h4 mb-0">Subscribe to Newsletter</h1>
                        <p class="text-secondary mb-0">Get updates straight to your inbox.</p>
                    </div>

                    <div class="card-body p-4">
                        <form action="{{ url('subscribe') }}" method="POST" class="needs-validation" novalidate>
                            @csrf

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" placeholder="name@example.com"
                                    value="{{ old('email') }}" required autofocus>
                                <label for="email">Email address</label>
                                <div class="invalid-feedback">
                                    @error('email')
                                        {{ $message }}
                                    @else
                                        Please enter a valid email.
                                    @enderror
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control @error('first_name') is-invalid @enderror"
                                    id="first_name" name="first_name" placeholder="Jane" value="{{ old('first_name') }}"
                                    required>
                                <label for="first_name">First name</label>
                                <div class="invalid-feedback">
                                    @error('first_name')
                                        {{ $message }}
                                    @else
                                        First name is required.
                                    @enderror
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control @error('last_name') is-invalid @enderror"
                                    id="last_name" name="last_name" placeholder="Doe" value="{{ old('last_name') }}"
                                    required>
                                <label for="last_name">Last name</label>
                                <div class="invalid-feedback">
                                    @error('last_name')
                                        {{ $message }}
                                    @else
                                        Last name is required.
                                    @enderror
                                </div>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="date" class="form-control @error('signup_date') is-invalid @enderror"
                                    id="signup_date" name="signup_date"
                                    value="{{ old('signup_date', now()->format('Y-m-d')) }}"
                                    max="{{ now()->format('Y-m-d') }}" required>
                                <label for="signup_date">Signup date</label>
                                <div class="invalid-feedback">
                                    @error('signup_date')
                                        {{ $message }}
                                    @else
                                        Please choose a valid date (not in the future).
                                    @enderror
                                </div>
                            </div>

                            <div class="form-floating mb-2">
                                <input type="text" class="form-control @error('tags') is-invalid @enderror"
                                    id="tags" name="tags" placeholder="marketing, product, weekly"
                                    value="{{ old('tags') }}"
                                    pattern="^\s*([A-Za-z0-9\- ]+\s*(,\s*[A-Za-z0-9\- ]+\s*)*)?$">
                                <label for="tags">Tags (comma separated)</label>
                                <div class="form-text">Example: <em>marketing, weekly, product</em></div>
                                <div class="invalid-feedback">
                                    @error('tags')
                                        {{ $message }}
                                    @else
                                        Use commas to separate tags (letters, numbers, dashes, spaces).
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg rounded-3">
                                    Subscribe
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS (alerts, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Bootstrap client-side validation helper -->
    <script>
        (() => {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>

</html>
