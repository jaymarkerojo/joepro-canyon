<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <title>JoePro</title>
</head>

<body class="bg-gray-50 text-gray-900">

    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-blue-600">
                JOEPRO
            </h1>

            <nav class="space-x-6">
                <a href="#" class="text-gray-700 hover:text-blue-600">
                    Home
                </a>

                <a href="#" class="text-gray-700 hover:text-blue-600">
                    Packages
                </a>

                <a href="#" class="text-gray-700 hover:text-blue-600">
                    About
                </a>

                <a href="#" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    Login
                </a>
            </nav>
        </div>
    </header>

    <main>

        <section class="bg-blue-600 text-white">
            <div class="max-w-7xl mx-auto px-6 py-24 text-center">

                <h2 class="text-5xl font-bold mb-6">
                    Discover Your Next Adventure
                </h2>

                <p class="text-xl mb-8 text-blue-100">
                    Explore breathtaking canyons, waterfalls, and islands
                    with JoePro.
                </p>

                <a href="#packages"
                   class="inline-block bg-white text-blue-600 font-semibold px-6 py-3 rounded-lg hover:bg-gray-100">
                    Explore Packages
                </a>

            </div>
        </section>

        <section id="packages" class="max-w-7xl mx-auto px-6 py-16">

            <h2 class="text-3xl font-bold text-center mb-10">
                Popular Adventures
            </h2>

            <div class="grid md:grid-cols-3 gap-8">

                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-xl font-bold mb-3">
                        Kawasan Falls Canyoneering
                    </h3>

                    <p class="text-gray-600 mb-4">
                        Experience waterfalls, cliff jumps, and turquoise
                        pools in Badian, Cebu.
                    </p>

                    <p class="text-blue-600 font-bold">
                        ₱1,500
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-xl font-bold mb-3">
                        Kalanggaman Island Hopping
                    </h3>

                    <p class="text-gray-600 mb-4">
                        Enjoy white-sand beaches, snorkeling, and crystal-clear
                        waters.
                    </p>

                    <p class="text-blue-600 font-bold">
                        ₱2,200
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-xl font-bold mb-3">
                        Extreme Canyoneering Challenge
                    </h3>

                    <p class="text-gray-600 mb-4">
                        Take on higher jumps, rappels, and challenging
                        water sections.
                    </p>

                    <p class="text-blue-600 font-bold">
                        ₱1,800
                    </p>
                </div>

            </div>

        </section>

    </main>

    <footer class="bg-gray-900 text-white text-center py-6">
        <p>
            © {{ date('Y') }} JoePro. All rights reserved.
        </p>
    </footer>

</body>
</html>
