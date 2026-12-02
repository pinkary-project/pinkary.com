<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pinkary has shut down</title>
    @vite('resources/css/app.css')
    <style>
        :root {
            color-scheme: light dark;
            --sunset-page: #f1f5f9;
            --sunset-surface: #ffffff;
            --sunset-border: #e2e8f0;
            --sunset-text: #0f172a;
            --sunset-muted: #475569;
            --sunset-accent: #db2777;
        }

        .sunset-logo svg:first-child {
            display: none;
        }

        .sunset-logo svg:last-child {
            display: block;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --sunset-page: #060c18;
                --sunset-surface: #0b1424;
                --sunset-border: rgb(51 65 85 / 45%);
                --sunset-text: #f8fafc;
                --sunset-muted: #94a3b8;
                --sunset-accent: #f472b6;
            }

            .sunset-logo svg:first-child {
                display: block;
            }

            .sunset-logo svg:last-child {
                display: none;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[var(--sunset-page)] font-sans text-[var(--sunset-text)] antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl flex-col justify-center px-5 py-12 sm:px-8 sm:py-16">
        <div class="sunset-logo mb-10 sm:mb-12">
            <x-pinkary-logo class="h-9 w-auto sm:h-10" />
        </div>

        <section>
            <p class="mb-3 text-sm text-[var(--sunset-muted)]">December 1, 2026</p>
            <h1 class="max-w-2xl text-3xl font-semibold tracking-tight sm:text-5xl">Pinkary has shut down.</h1>
            <p class="mt-5 max-w-2xl text-base leading-7 text-[var(--sunset-muted)] sm:text-lg sm:leading-8">
                Pinkary is now offline. Posts, profiles, feeds, and data exports are no longer available. Thank you to
                everyone who used the site and helped build it.
            </p>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                <a
                    href="https://dev-null.sh"
                    class="inline-flex min-h-12 items-center justify-center rounded-lg bg-pink-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-pink-600"
                >Visit devnull</a>
                <a
                    href="https://nunomaduro.com/posts/sunsetting-pinkary"
                    class="inline-flex min-h-12 items-center justify-center rounded-lg border border-[var(--sunset-border)] px-5 py-3 text-sm font-semibold transition hover:border-pink-400 hover:text-[var(--sunset-accent)]"
                >Read the full note</a>
            </div>

            <div class="my-10 border-t border-[var(--sunset-border)] sm:my-12"></div>

            <div class="grid gap-8 sm:grid-cols-2 sm:gap-10">
                <section>
                    <h2 class="text-lg font-semibold">Why Pinkary ended</h2>
                    <p class="mt-2 text-sm leading-6 text-[var(--sunset-muted)]">
                        After building devnull, it became clear that it was the next version of Pinkary. Maintaining
                        both services did not make sense, so the team is focusing its effort on devnull.
                    </p>
                </section>
                <section>
                    <h2 class="text-lg font-semibold">The code stays open source</h2>
                    <p class="mt-2 text-sm leading-6 text-[var(--sunset-muted)]">
                        Pinkary started as a weekend project and reached 1,000 users that first weekend. It grew with
                        the help of its community and contributors. A special thank you to Punyapal Shah for being a
                        major part of Pinkary, and to everyone who helped along the way.
                    </p>
                    <a
                        href="https://github.com/pinkary-project/pinkary.com"
                        class="mt-3 inline-flex text-sm font-semibold text-[var(--sunset-accent)] underline decoration-current/40 underline-offset-4 hover:decoration-current"
                    >Browse the source code</a>
                </section>
            </div>
        </section>

        @if (now()->greaterThanOrEqualTo('2026-12-07'))
            <p class="mt-6 text-center text-xs leading-5 text-[var(--sunset-muted)] sm:mt-8">
                This page is planned to stay online through December 2026. Pinkary’s infrastructure is scheduled for
                removal on January 1, 2027.
            </p>
        @endif
    </main>
</body>
</html>
