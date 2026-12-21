/* =========================================================
   MEASUREMATE JAVASCRIPT
========================================================= */


/* =========================================================
   SIDEBAR
========================================================= */

function toggleSidebar() {

    const sidebar =
        document.getElementById("sidebar");

    const overlay =
        document.getElementById("sidebarOverlay");


    sidebar.classList.toggle("open");

    overlay.classList.toggle("active");
}


/* =========================================================
   CLOSE SIDEBAR
========================================================= */

function closeSidebar() {

    const sidebar =
        document.getElementById("sidebar");

    const overlay =
        document.getElementById("sidebarOverlay");


    sidebar.classList.remove("open");

    overlay.classList.remove("active");
}


/* =========================================================
   CLOSE SIDEBAR WHEN NAVIGATION IS CLICKED
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const navigationItems =
            document.querySelectorAll(".nav-item");


        navigationItems.forEach(
            function (item) {

                item.addEventListener(
                    "click",
                    function () {

                        closeSidebar();

                    }
                );

            }
        );

    }
);


/* =========================================================
   HEADER NOTIFICATION
========================================================= */

function showNotification(type) {

    if (type === "Settings") {

        alert(
            "⚙️ Settings\n\n" +
            "The settings section is available " +
            "from the sidebar."
        );

    }


    else if (type === "Profile") {

        alert(
            "👤 Student Profile\n\n" +
            "The student account system will be " +
            "connected to MySQL later."
        );

    }

}


/* =========================================================
   MEASUREMENT CHALLENGE
========================================================= */

function startMeasureChallenge() {

    alert(
        "📏 Measurement Challenge\n\n" +
        "This activity will allow students to " +
        "practice measuring physical quantities."
    );

}


/* =========================================================
   GAMES
========================================================= */

function startGame(gameName) {

    alert(
        "🎮 " +
        gameName +
        "\n\n" +
        "The game module will be developed next."
    );

}


/* =========================================================
   SETTINGS
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const soundToggle =
            document.getElementById("soundToggle");

        const reminderToggle =
            document.getElementById("reminderToggle");


        if (soundToggle) {

            soundToggle.addEventListener(
                "change",
                function () {

                    if (this.checked) {

                        console.log(
                            "Sound effects enabled."
                        );

                    }

                    else {

                        console.log(
                            "Sound effects disabled."
                        );

                    }

                }
            );

        }


        if (reminderToggle) {

            reminderToggle.addEventListener(
                "change",
                function () {

                    if (this.checked) {

                        alert(
                            "🔔 Learning reminders enabled."
                        );

                    }

                    else {

                        alert(
                            "🔕 Learning reminders disabled."
                        );

                    }

                }
            );

        }

    }
);


/* =========================================================
   PREVENT ERRORS FROM EMPTY LINKS
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        console.log(
            "MeasureMate application loaded successfully."
        );

    }
);