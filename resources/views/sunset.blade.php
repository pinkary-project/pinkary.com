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

        @media (prefers-color-scheme: dark) {
            :root {
                --sunset-page: #060c18;
                --sunset-surface: #0b1424;
                --sunset-border: rgb(51 65 85 / 45%);
                --sunset-text: #f8fafc;
                --sunset-muted: #94a3b8;
                --sunset-accent: #f472b6;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[var(--sunset-page)] font-sans text-[var(--sunset-text)] antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl flex-col justify-center px-5 py-12 sm:px-8 sm:py-20">
        <p class="mb-10 w-fit text-2xl font-bold tracking-tight" aria-label="Pinkary">
            Pinkary<span class="text-[var(--sunset-accent)]">.</span>
        </p>

        <section class="rounded-2xl border border-[var(--sunset-border)] bg-[var(--sunset-surface)] p-6 shadow-sm sm:p-10">
            <p class="mb-4 text-sm font-semibold text-[var(--sunset-accent)]">A note to the Pinkary community</p>
            <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">Pinkary has shut down.</h1>
            <p class="mt-5 max-w-2xl text-base leading-7 text-[var(--sunset-muted)] sm:text-lg">
                On December 1, 2026, Pinkary went offline and this page took its place. Posts, profiles, feeds, and data
                exports are no longer available here.
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a
                    href="https://dev-null.sh"
                    class="inline-flex min-h-12 items-center justify-center rounded-lg bg-pink-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-pink-600"
                >Visit devnull</a>
                <a
                    href="https://nunomaduro.com/posts/sunsetting-pinkary"
                    class="inline-flex min-h-12 items-center justify-center rounded-lg border border-[var(--sunset-border)] px-5 py-3 text-sm font-semibold transition hover:border-pink-400 hover:text-[var(--sunset-accent)]"
                >Read the full note</a>
            </div>

            <div class="my-9 border-t border-[var(--sunset-border)]"></div>

            <div class="grid gap-8 sm:grid-cols-2">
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

        <p class="mt-6 text-center text-xs leading-5 text-[var(--sunset-muted)]">
            This page is planned to stay online through December 2026. Pinkary’s infrastructure is scheduled for removal
            on January 1, 2027.
        </p>
    </main>
</body>
</html>
