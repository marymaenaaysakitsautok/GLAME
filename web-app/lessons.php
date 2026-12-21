<?php
/*
|--------------------------------------------------------------------------
| GLAME - INTERACTIVE LESSONS
| Eight-week measurement and scientific investigation curriculum
|--------------------------------------------------------------------------
*/

mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';
require_once __DIR__ . '/check_login.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["user_id"])) {
    header("Location: " . (basename(__DIR__) === "student" ? "../login.php" : "login.php"));
    exit;
}

$userId   = (int) $_SESSION["user_id"];
$userName = $_SESSION["user_name"] ?? "Student";
$userRole = strtolower($_SESSION["user_role"] ?? "student");

/* CSRF token for the Quick Check form (kept in the session). */
if (empty($_SESSION["lessons_csrf"]) || !is_string($_SESSION["lessons_csrf"])) {
    $_SESSION["lessons_csrf"] = function_exists("random_bytes")
        ? bin2hex(random_bytes(32))
        : bin2hex(openssl_random_pseudo_bytes(32));
}
$csrfToken = $_SESSION["lessons_csrf"];

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection unavailable. Check config.php.");
}

$conn->set_charset("utf8mb4");

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/*
|--------------------------------------------------------------------------
| EIGHT-WEEK CURRICULUM
|--------------------------------------------------------------------------
*/

$lessons = [
    1 => [
        "title" => "Why Do We Measure?",
        "subtitle" => "Discover physical quantities and standard units",
        "guide" => "Hello, scientist! Let's discover why standard units make measurements fair.",
        "cards" => [
            [
                "title" => "Who Is Correct?",
                "art" => "📏",
                "text" => "Ana measures a desk as 7 handspans. Ben measures the same desk as 9 handspans. Their hands are different sizes. Who is correct?",
                "tip" => "Both used their own handspans, but the results are difficult to compare. A standard ruler gives a more consistent measurement."
            ],
            [
                "title" => "Physical Quantities",
                "art" => "🔍",
                "text" => "A physical quantity is a property of matter or an event that can be measured.",
                "tip" => "Length describes how long something is. Mass describes the amount of matter. Volume describes occupied space. Time measures duration. Temperature describes how hot or cold something is.",
                "examples" => [
                    ["name"=>"Length","symbol"=>"📏","detail"=>"How long or far something is. Common unit: meter (m)."],
                    ["name"=>"Mass","symbol"=>"⚖️","detail"=>"Amount of matter. SI base unit: kilogram (kg); gram (g) is commonly used for smaller objects."],
                    ["name"=>"Volume","symbol"=>"🧪","detail"=>"The space occupied by an object or substance. SI unit: cubic meter (m³); liter (L) and milliliter (mL) are common units."],
                    ["name"=>"Time","symbol"=>"⏱️","detail"=>"Duration of an event. SI base unit: second (s)."],
                    ["name"=>"Temperature","symbol"=>"🌡️","detail"=>"How hot or cold something is. Kelvin (K) is the SI base unit; degrees Celsius (°C) is common in classrooms."]
                ],
                "glossary" => ["physical quantity"=>"A measurable property of matter or an event."]
            ],
            [
                "title" => "Non-Standard and Standard Units",
                "art" => "📏",
                "text" => "A non-standard unit is an informal unit, such as a handspan, footstep, or paper clip. It can be useful for a quick estimate, but results may differ from person to person. A standard unit is agreed upon and gives measurements that can be compared.",
                "tip" => "Use non-standard units to understand why shared units matter. Use standard metric units for scientific records.",
                "examples" => [
                    ["name"=>"Handspan","symbol"=>"✋","detail"=>"A non-standard way to estimate length. Hand sizes differ."],
                    ["name"=>"Paper clip","symbol"=>"📎","detail"=>"Can be used informally to compare short lengths."],
                    ["name"=>"Meter","symbol"=>"📏","detail"=>"A standard SI unit of length that can be used consistently."]
                ],
                "glossary" => ["non-standard unit"=>"An informal unit that may vary between people or objects.","standard unit"=>"An agreed unit that allows measurements to be compared."]
            ],
            [
                "title" => "Standard Units",
                "art" => "📐",
                "text" => "Scientists use standard units so other people can understand, repeat, and compare their measurements.",
                "tip" => "Tap each quantity to see its unit and a real-life example.",
                "examples" => [
                    ["name"=>"Length — m","symbol"=>"📏","detail"=>"Meter: measure the length of a desk."],
                    ["name"=>"Mass — kg","symbol"=>"⚖️","detail"=>"Kilogram: measure the mass of a school bag."],
                    ["name"=>"Time — s","symbol"=>"⏱️","detail"=>"Second: measure how long an activity takes."],
                    ["name"=>"Temperature — K / °C","symbol"=>"🌡️","detail"=>"Kelvin is the SI base unit. Celsius is common in school experiments."],
                    ["name"=>"Volume — m³","symbol"=>"🧪","detail"=>"Cubic meter is the SI unit of volume. Liters are useful for liquids."]
                ],
                "glossary" => ["SI"=>"International System of Units."]
            ],
            [
                "title" => "Metric Prefix Ladder",
                "art" => "🪜",
                "text" => "Kilo means one thousand times the base unit. Centi means one hundredth. Milli means one thousandth.",
                "tip" => "For length: 1 km = 1,000 m; 1 m = 100 cm; 1 cm = 10 mm.",
                "formula" => "km → m → cm → mm",
                "glossary" => [
                    "kilo"=>"A prefix meaning one thousand.",
                    "centi"=>"A prefix meaning one hundredth.",
                    "milli"=>"A prefix meaning one thousandth."
                ]
            ]
        ],
        "quiz" => [
            ["q"=>"Why might two pupils get different handspan measurements?","options"=>["Their hands may be different sizes","The desk changes size","A handspan is always one meter","A ruler is broken"],"answer"=>0],
            ["q"=>"What is the SI base unit of length?","options"=>["Liter","Meter","Gram","Minute"],"answer"=>1],
            ["q"=>"Which is a non-standard unit?","options"=>["Meter","Kilogram","Handspan","Second"],"answer"=>2]
        ]
    ],

    2 => [
        "title" => "Measuring Length",
        "subtitle" => "Use rulers and choose the right measuring tool",
        "guide" => "Line up the zero mark, read carefully, and always record the unit.",
        "cards" => [
            [
                "title"=>"Parts of a Ruler","art"=>"📏",
                "text"=>"A ruler has a zero mark, centimeter marks, and smaller millimeter divisions. One centimeter equals ten millimeters.",
                "tip"=>"Use the zoom control to enlarge the ruler. Tap a mark to learn about it.",
                "ruler"=>true,
                "glossary"=>["centimeter"=>"One hundredth of a meter.","millimeter"=>"One thousandth of a meter."]
            ],
            [
                "title"=>"How to Read a Ruler","art"=>"👁️",
                "text"=>"Line up the object's edge with zero when possible. If it starts elsewhere, subtract the starting reading from the ending reading. Keep the ruler flat and look directly above the mark.",
                "tip"=>"Read the smallest division shown and include the correct unit. Record the estimated final digit only when the instrument scale supports it; do not report more decimal places than the tool can justify. Virtual ruler examples are simulated; measure real objects for actual readings.",
                "steps"=>["Align the object's start with zero when possible.","If it starts elsewhere, record the start and end readings, then subtract: length = end − start.","Keep the ruler straight and flat.","Look directly above the mark at eye level.","Read the smallest marked division and estimate one final digit only when appropriate.","Record the measurement and unit."],
                "glossary"=>["parallax"=>"An apparent reading error caused by viewing a scale from the wrong angle."]
            ],
            [
                "title"=>"Estimate Before Measuring","art"=>"🎯",
                "text"=>"An estimate is a sensible value close to the expected measurement. Look at the object and choose a likely unit before using the tool. Estimating helps you notice readings that may be unreasonable.",
                "tip"=>"If a pencil is about 15 cm long, an estimate of 1,500 m is not reasonable. Check the unit and scale.",
                "examples"=>[
                    ["name"=>"Estimate","symbol"=>"💭","detail"=>"Predict a reasonable length before measuring."],
                    ["name"=>"Measure","symbol"=>"📏","detail"=>"Use the instrument to obtain the measured value."],
                    ["name"=>"Compare","symbol"=>"🔎","detail"=>"Check whether the measured value is close to your estimate."]
                ],
                "glossary"=>["estimate"=>"A reasonable approximate value made before measuring."]
            ],
            [
                "title"=>"Choose the Right Tool","art"=>"🧰",
                "text"=>"Different measuring jobs need different tools.",
                "tip"=>"Tap a tool to learn what it measures.",
                "examples"=>[
                    ["name"=>"Ruler","symbol"=>"📏","detail"=>"Small objects such as pencils and notebooks."],
                    ["name"=>"Meterstick","symbol"=>"📐","detail"=>"Longer objects such as desks and doors."],
                    ["name"=>"Tape measure","symbol"=>"🪡","detail"=>"Furniture, waist measurements, and room dimensions."],
                    ["name"=>"Trundle wheel","symbol"=>"🚲","detail"=>"Long distances along a path or road."]
                ]
            ],
            [
                "title"=>"Convert Length Units","art"=>"↔️",
                "text"=>"Convert between kilometers, meters, centimeters, and millimeters by multiplying or dividing by the correct factor.",
                "tip"=>"250 cm = 2.5 m. 4.8 cm = 48 mm. 2 km = 2,000 m.",
                "formula"=>"250 cm ÷ 100 = 2.5 m",
                "glossary"=>["convert"=>"Change a measurement into an equivalent unit."]
            ]
        ],
        "quiz"=>[
            ["q"=>"A pencil begins at 2 cm and ends at 12 cm. How long is it?","options"=>["14 cm","10 cm","12 cm","2 cm"],"answer"=>1],
            ["q"=>"How many millimeters are in one centimeter?","options"=>["100","1,000","10","0.1"],"answer"=>2],
            ["q"=>"A ruler's smallest marked division is 1 mm. Which reading is most appropriate?","options"=>["12.34567 cm","12.4 cm","12.400000 cm","12 km"],"answer"=>1]
        ]
    ],

    3 => [
        "title"=>"Mass",
        "subtitle"=>"Understand mass and use a balance",
        "guide"=>"Let's compare masses and learn how balances help us measure objects.",
        "cards"=>[
            [
                "title"=>"What Is Mass?","art"=>"⚖️",
                "text"=>"Mass describes the amount of matter in an object. The SI base unit is kilogram (kg). Smaller units include gram (g) and milligram (mg).",
                "tip"=>"Approximate examples: a small coin may be around 5 g, a mango around 250 g, and a pupil around 40 kg. Actual values vary.",
                "examples"=>[
                    ["name"=>"Small coin","symbol"=>"🪙","detail"=>"A small coin may have a mass of about 5 g, depending on the coin."],
                    ["name"=>"Mango","symbol"=>"🥭","detail"=>"A mango might have a mass around 250 g, depending on size."],
                    ["name"=>"Pupil","symbol"=>"🧑","detail"=>"A pupil's mass varies widely."]
                ],
                "glossary"=>["mass"=>"The amount of matter in an object."]
            ],
            [
                "title"=>"Mass Versus Weight","art"=>"🌍",
                "text"=>"Mass is the amount of matter in an object. Weight is the force of gravity acting on it.",
                "tip"=>"The same pupil's mass stays the same on Earth and the Moon, but their weight is smaller on the Moon.",
                "glossary"=>["weight"=>"The gravitational force acting on an object."]
            ],
            [
                "title"=>"Tools for Measuring Mass","art"=>"🧰",
                "text"=>"Balances and scales measure mass using different methods.",
                "tip"=>"Choose a suitable tool and check its zero before measuring.",
                "examples"=>[
                    ["name"=>"Triple-beam balance","symbol"=>"⚖️","detail"=>"Uses riders on beams. Parts include pan, riders, beams, pointer, and zero adjustment."],
                    ["name"=>"Platform balance","symbol"=>"📦","detail"=>"Supports larger objects on a platform."],
                    ["name"=>"Digital scale","symbol"=>"🔢","detail"=>"Displays a numerical reading. Check that it is zeroed."]
                ]
            ],
            [
                "title"=>"How to Use a Balance","art"=>"🧪",
                "text"=>"Place the balance on a stable surface. Check zero, place the object on the pan, move the riders from the largest scale to the smallest, and add the values when balanced.",
                "tip"=>"Convert using the metric relationships: 1 kg = 1,000 g; 1 g = 1,000 mg. Example: 2.5 kg = 2,500 g and 750 mg = 0.75 g.",
                "steps"=>["Check that the balance reads zero.","Place the object on the pan.","Move the riders until balanced.","Add the values and record the unit."],
                "glossary"=>["rider"=>"A movable weight used on a balance beam."]
            ]
        ],
        "quiz"=>[
            ["q"=>"What is the SI base unit of mass?","options"=>["Gram","Kilogram","Newton","Liter"],"answer"=>1],
            ["q"=>"How many grams are in one kilogram?","options"=>["10","100","1,000","10,000"],"answer"=>2],
            ["q"=>"Which instrument is suitable for measuring the mass of a small object?","options"=>["Balance","Thermometer","Stopwatch","Meterstick"],"answer"=>0]
        ]
    ],

    4 => [
        "title"=>"Volume",
        "subtitle"=>"Measure liquids and solid objects",
        "guide"=>"Explore volume using graduated cylinders, measuring tools, and simple calculations.",
        "cards"=>[
            [
                "title"=>"What Is Volume?","art"=>"🧪",
                "text"=>"Volume is the amount of three-dimensional space occupied by an object or substance. Liquid volume is commonly recorded in liters (L) or milliliters (mL). Solid volume may be recorded in cubic centimeters (cm³) or cubic meters (m³).",
                "tip"=>"1 mL = 1 cm³; 1 L = 1,000 mL. The SI unit of volume is cubic meter (m³). A liter is a commonly accepted unit for use with the SI, but it is not an SI base unit.",
                "examples"=>[
                    ["name"=>"Liter","symbol"=>"🥛","detail"=>"Useful for many liquid volumes."],
                    ["name"=>"Milliliter","symbol"=>"💧","detail"=>"Useful for smaller liquid volumes."],
                    ["name"=>"Cubic centimeter","symbol"=>"🧊","detail"=>"Often used for small solid objects."],
                    ["name"=>"Cubic meter","symbol"=>"📦","detail"=>"The SI unit of volume."]
                ],
                "glossary"=>["volume"=>"The amount of three-dimensional space occupied."]
            ],
            [
                "title"=>"Volume-Measuring Tools","art"=>"🧪",
                "text"=>"Choose a tool that suits the substance and the accuracy required.",
                "tip"=>"Tap each tool to see an example.",
                "examples"=>[
                    ["name"=>"Graduated cylinder","symbol"=>"🧪","detail"=>"Measures liquid volume using marked graduations."],
                    ["name"=>"Measuring cup","symbol"=>"🥛","detail"=>"Useful for approximate kitchen or classroom measurements."],
                    ["name"=>"Beaker","symbol"=>"⚗️","detail"=>"Holds and mixes liquids; its markings may be less precise."],
                    ["name"=>"Syringe","symbol"=>"💉","detail"=>"Measures or transfers small liquid volumes when suitable."]
                ]
            ],
            [
                "title"=>"Read the Meniscus","art"=>"💧",
                "text"=>"Many liquids form a curved surface in a narrow container. For water in a typical graduated cylinder, read the bottom of the meniscus at eye level.",
                "tip"=>"Place the cylinder on a level surface, allow the liquid to settle, and look straight across the bottom of the curve.",
                "formula"=>"Read at eye level 👁️",
                "glossary"=>["meniscus"=>"The curved surface of a liquid in a container."]
            ],
            [
                "title"=>"Volume of Regular Solids","art"=>"📦",
                "text"=>"For a rectangular solid, multiply its length by width by height. Measure all three dimensions in the same unit before calculating.",
                "tip"=>"Example: 5 cm × 4 cm × 2 cm = 40 cm³. The answer is in cubic centimeters because each dimension was measured in centimeters.",
                "formula"=>"V = length × width × height"
            ],
            [
                "title"=>"Water Displacement","art"=>"🪨",
                "text"=>"An irregular solid that can safely be submerged and does not dissolve or react in water can be measured using water displacement. Record the initial water level, carefully add the object, then record the final level.",
                "tip"=>"Volume = final water volume − initial water volume. Example: 45 mL − 30 mL = 15 mL.",
                "formula"=>"V = final − initial"
            ]
        ],
        "quiz"=>[
            ["q"=>"How many milliliters are in one liter?","options"=>["10","100","1,000","10,000"],"answer"=>2],
            ["q"=>"Water rises from 30 mL to 45 mL when a stone is submerged. What is its volume?","options"=>["75 mL","15 mL","30 mL","45 mL"],"answer"=>1],
            ["q"=>"What is the volume of a box measuring 5 cm × 4 cm × 2 cm?","options"=>["11 cm³","20 cm³","40 cm³","40 cm"],"answer"=>2]
        ]
    ],

    5 => [
        "title"=>"Time and Temperature",
        "subtitle"=>"Measure duration and temperature",
        "guide"=>"Scientists measure time and temperature to understand how events and materials change.",
        "cards"=>[
            [
                "title"=>"Understanding Time","art"=>"⏱️",
                "text"=>"The second (s) is the SI base unit of time. Minutes and hours are also commonly used.",
                "tip"=>"1 minute = 60 seconds. 1 hour = 3,600 seconds.",
                "examples"=>[
                    ["name"=>"Clock","symbol"=>"🕒","detail"=>"Shows the time of day."],
                    ["name"=>"Stopwatch","symbol"=>"⏱️","detail"=>"Measures elapsed time."],
                    ["name"=>"Timer","symbol"=>"⏲️","detail"=>"Counts down or tracks a duration."]
                ],
                "glossary"=>["elapsed time"=>"The time between the start and end of an event."]
            ],
            [
                "title"=>"Using a Stopwatch","art"=>"⏱️",
                "text"=>"Start timing when an event begins and stop when it ends. Use Lap to record an interval and Reset before a new trial.",
                "tip"=>"01:12.45 can mean 1 minute, 12 seconds, and 45 hundredths of a second.",
                "steps"=>["Start when the event begins.","Stop when it ends.","Use Lap when needed.","Reset before the next trial."]
            ],
            [
                "title"=>"Understanding Temperature","art"=>"🌡️",
                "text"=>"Temperature describes how hot or cold something is. Kelvin (K) is the SI base unit. Degrees Celsius (°C) are commonly used in school investigations.",
                "tip"=>"At standard atmospheric pressure, pure water freezes at about 0 °C and boils at about 100 °C.",
                "examples"=>[
                    ["name"=>"Ice water","symbol"=>"🧊","detail"=>"Near 0 °C under ordinary atmospheric conditions."],
                    ["name"=>"Room","symbol"=>"🏠","detail"=>"Room temperature varies with the environment."],
                    ["name"=>"Hot water","symbol"=>"♨️","detail"=>"Use appropriate safety precautions."]
                ],
                "glossary"=>["temperature"=>"A physical quantity describing how hot or cold something is."]
            ],
            [
                "title"=>"Convert Celsius and Fahrenheit","art"=>"🌡️",
                "text"=>"Celsius (°C) and Fahrenheit (°F) are two temperature scales. To convert Celsius to Fahrenheit, multiply by 9/5 and add 32. To convert Fahrenheit to Celsius, subtract 32 and multiply by 5/9.",
                "tip"=>"Example: 20 °C × 9/5 + 32 = 68 °F. Example: (68 °F − 32) × 5/9 = 20 °C. Kelvin (K) remains the SI base unit of temperature.",
                "formula"=>"°F = (°C × 9/5) + 32\n°C = (°F − 32) × 5/9",
                "examples"=>[
                    ["name"=>"0 °C","symbol"=>"🧊","detail"=>"Equals 32 °F; water freezes near this temperature at standard atmospheric pressure."],
                    ["name"=>"20 °C","symbol"=>"🌤️","detail"=>"Equals 68 °F."],
                    ["name"=>"100 °C","symbol"=>"♨️","detail"=>"Equals 212 °F; water boils near this temperature at standard atmospheric pressure."]
                ],
                "glossary"=>["Celsius"=>"A temperature scale measured in degrees Celsius (°C).","Fahrenheit"=>"A temperature scale measured in degrees Fahrenheit (°F)."]
            ],
            [
                "title"=>"Reading a Thermometer","art"=>"🌡️",
                "text"=>"Use a suitable thermometer. Position its sensing part correctly, wait for the reading to stabilize, and read at eye level.",
                "tip"=>"Check the scale divisions and record the reading with its unit, such as °C. Do not touch hot or hazardous materials; follow the teacher's safety directions.",
                "steps"=>["Choose a suitable thermometer.","Place its sensing part correctly.","Wait for the reading to stabilize.","Read at eye level and record the unit."]
            ]
        ],
        "quiz"=>[
            ["q"=>"How many seconds are in one minute?","options"=>["30","60","100","3,600"],"answer"=>1],
            ["q"=>"Which instrument measures temperature?","options"=>["Stopwatch","Ruler","Thermometer","Balance"],"answer"=>2],
            ["q"=>"20 °C is equal to which Fahrenheit temperature?","options"=>["20 °F","32 °F","68 °F","100 °F"],"answer"=>2]
        ]
    ],

    6 => [
        "title"=>"How Good Is My Measurement?",
        "subtitle"=>"Explore accuracy, precision, and error",
        "guide"=>"Good scientists check measurements, reduce errors, and repeat trials.",
        "cards"=>[
            [
                "title"=>"Accuracy and Precision","art"=>"🎯",
                "text"=>"Accuracy describes how close a measurement is to an accepted value. Precision describes how close repeated measurements are to each other.",
                "tip"=>"Results can be precise but inaccurate when readings cluster together away from the accepted value.",
                "examples"=>[
                    ["name"=>"Accurate and precise","symbol"=>"🎯","detail"=>"Readings are close to the accepted value and to each other."],
                    ["name"=>"Precise, not accurate","symbol"=>"📍","detail"=>"Readings cluster together away from the accepted value."],
                    ["name"=>"Accurate on average","symbol"=>"🌀","detail"=>"Readings vary but their average may be near the accepted value."],
                    ["name"=>"Neither","symbol"=>"❌","detail"=>"Readings vary and are away from the accepted value."]
                ],
                "glossary"=>["accuracy"=>"Closeness to an accepted value.","precision"=>"Closeness of repeated measurements to one another."]
            ],
            [
                "title"=>"Sources of Error","art"=>"⚠️",
                "text"=>"Measurement errors can come from parallax, zero error, an unsuitable tool or unit, or human reaction time. A mistake, such as writing a value incorrectly, is different from an unavoidable measurement uncertainty.",
                "tip"=>"Tap a source of error to learn more.",
                "examples"=>[
                    ["name"=>"Parallax","symbol"=>"👁️","detail"=>"Viewing a scale from an angle can cause an incorrect reading."],
                    ["name"=>"Zero error","symbol"=>"0️⃣","detail"=>"An instrument may not read zero when it should."],
                    ["name"=>"Wrong tool","symbol"=>"🧰","detail"=>"An unsuitable instrument or unit can make a result unreliable."],
                    ["name"=>"Reaction time","symbol"=>"⏱️","detail"=>"Human delay affects short stopwatch timings."]
                ],
                "glossary"=>["zero error"=>"An offset caused by an instrument not starting at zero."]
            ],
            [
                "title"=>"Compare Repeated Trials","art"=>"🔁",
                "text"=>"Repeated trials help you see how consistent measurements are. Record every valid reading, use the same method and conditions, then compare the results using the mean and range when appropriate.",
                "tip"=>"Example: 15.1 cm, 14.9 cm, and 15.0 cm have a mean of 15.0 cm and a range of 0.2 cm.",
                "examples"=>[
                    ["name"=>"Consistent method","symbol"=>"📋","detail"=>"Use the same instrument, unit, and procedure for each trial."],
                    ["name"=>"Mean","symbol"=>"➗","detail"=>"Add the readings and divide by the number of readings."],
                    ["name"=>"Range","symbol"=>"↔️","detail"=>"Subtract the lowest reading from the highest reading."]
                ],
                "glossary"=>["repeated trial"=>"A repeated measurement made using the same method."]
            ],
            [
                "title"=>"Reduce Measurement Error","art"=>"✅",
                "text"=>"Use the right tool, check zero, read scales at eye level, and repeat measurements at least three times when appropriate.",
                "tip"=>"Keep the method and conditions consistent across trials.",
                "steps"=>["Choose a suitable tool and unit.","Check the instrument's zero.","Read at eye level.","Repeat measurements when appropriate."]
            ],
            [
                "title"=>"Mean and Range","art"=>"➗",
                "text"=>"Mean is the sum of all measurements divided by the number of measurements. Range is the highest measurement minus the lowest.",
                "tip"=>"For 15.1 cm, 14.9 cm, and 15.0 cm: mean = 15.0 cm; range = 0.2 cm.",
                "formula"=>"Mean = sum ÷ number of values\nRange = highest − lowest",
                "glossary"=>["mean"=>"The arithmetic average.","range"=>"The highest value minus the lowest value."]
            ]
        ],
        "quiz"=>[
            ["q"=>"What does precision describe?","options"=>["Closeness to an accepted value only","Closeness of repeated measurements","The color of a tool","The number of units"],"answer"=>1],
            ["q"=>"What is the mean of 15.1, 14.9, and 15.0 cm?","options"=>["14.0 cm","15.0 cm","15.1 cm","45.0 cm"],"answer"=>1],
            ["q"=>"Which action helps reduce parallax error?","options"=>["Read from an angle","Read at eye level","Use any unit","Skip the scale"],"answer"=>1]
        ]
    ],

    7 => [
        "title"=>"Organizing Data",
        "subtitle"=>"Use tables and graphs to reveal patterns",
        "guide"=>"Your measurements tell a story. Organize them so patterns are easier to understand.",
        "cards"=>[
            [
                "title"=>"Why Organize Data?","art"=>"📊",
                "text"=>"Raw data can be difficult to read. Tables organize values, while graphs help people see patterns, differences, and changes.",
                "tip"=>"Clear organization makes scientific results easier to compare and communicate.",
                "glossary"=>["raw data"=>"Measurements and observations before they have been organized."]
            ],
            [
                "title"=>"Parts of a Data Table","art"=>"📋",
                "text"=>"A good table has a clear title, column headings with units, rows for each trial or category, and an average column when appropriate. Keep the same unit in each measurement column. Convert values first or use separate columns if units differ.",
                "tip"=>"Use Mass (g), not just Mass. Example title: Mass of Three Objects. Include every raw reading before calculating an average.",
                "table"=>true,
                "glossary"=>["trial"=>"One attempt or repetition of a measurement."]
            ],
            [
                "title"=>"Organize Raw Measurements","art"=>"🧾",
                "text"=>"Raw data are the original observations or measurements you collect. Before interpreting them, arrange the values in a table with a title, clear headings, units, and one row for each object or trial.",
                "tip"=>"Do not change or invent measured values. If a value is missing, mark it as not recorded instead of guessing.",
                "table"=>true,
                "glossary"=>["raw data"=>"Original observations and measurements before analysis."]
            ],
            [
                "title"=>"Choose the Right Graph","art"=>"📈",
                "text"=>"Choose a graph that fits the question and type of data.",
                "tip"=>"Tap each graph type to learn when it is useful.",
                "examples"=>[
                    ["name"=>"Bar graph","symbol"=>"📊","detail"=>"Compares separate categories, such as the masses of different objects."],
                    ["name"=>"Line graph","symbol"=>"📈","detail"=>"Shows changes over time, such as temperature during cooling."],
                    ["name"=>"Pie graph","symbol"=>"🥧","detail"=>"Shows meaningful parts of a whole."]
                ]
            ],
            [
                "title"=>"Parts of a Graph","art"=>"📉",
                "text"=>"A graph should have a descriptive title, labeled axes with units, an appropriate and even scale, and accurately plotted values. The independent variable is usually placed on the x-axis and the dependent variable on the y-axis.",
                "tip"=>"The x-axis often shows the independent variable; the y-axis often shows the dependent variable.",
                "formula"=>"Title + labeled axes + units + scale",
                "glossary"=>[
                    "independent variable"=>"The factor deliberately changed.",
                    "dependent variable"=>"The outcome measured."
                ]
            ]
        ],
        "quiz"=>[
            ["q"=>"Which graph is useful for showing temperature changes over time?","options"=>["Line graph","Pie graph only","Unlabeled table","No graph"],"answer"=>0],
            ["q"=>"What should a measurement table heading include when appropriate?","options"=>["A unit","Only a picture","No label","An unrelated sentence"],"answer"=>0],
            ["q"=>"Which graph is best for comparing separate categories?","options"=>["Bar graph","Line graph only","No graph","Unlabeled drawing"],"answer"=>0]
        ]
    ],

    8 => [
        "title"=>"Be a Young Scientist",
        "subtitle"=>"Plan, measure, analyze, and share",
        "guide"=>"You are ready to investigate! Collect reliable data and explain your conclusion using evidence.",
        "cards"=>[
            [
                "title"=>"Ask a Problem and Make a Hypothesis","art"=>"💡",
                "text"=>"Begin with a clear, testable problem or question. A hypothesis is a prediction that can be checked through an investigation. One useful format is: If ___, then ___, because ___.",
                "tip"=>"Example: If a pendulum is made longer, then its swing time may increase.",
                "steps"=>["Ask a problem","Make a hypothesis"],
                "glossary"=>["hypothesis"=>"A testable prediction about what may happen."]
            ],
            [
                "title"=>"Identify the Variables","art"=>"🔀",
                "text"=>"The independent variable is what you change. The dependent variable is what you measure. Controlled variables are kept the same.",
                "tip"=>"For a pendulum investigation, change length, measure swing time, and keep the bob and release method consistent.",
                "examples"=>[
                    ["name"=>"Independent","symbol"=>"🔧","detail"=>"The factor changed, such as pendulum length."],
                    ["name"=>"Dependent","symbol"=>"⏱️","detail"=>"The outcome measured, such as swing time."],
                    ["name"=>"Controlled","symbol"=>"📌","detail"=>"Factors kept consistent, such as the bob and release method."]
                ],
                "glossary"=>["controlled variable"=>"A factor kept consistent during a fair test."]
            ],
            [
                "title"=>"Use Standard Units and Tools","art"=>"📏",
                "text"=>"Choose the correct instrument and unit for each quantity. Check the instrument, estimate when useful, measure carefully, and record actual readings with units. Do not replace real observations with invented values.",
                "tip"=>"Review the tools and units from Lessons 1–5.",
                "examples"=>[
                    ["name"=>"Length — m","symbol"=>"📏","detail"=>"Meter; ruler or measuring tape."],
                    ["name"=>"Mass — kg","symbol"=>"⚖️","detail"=>"Kilogram; balance or scale."],
                    ["name"=>"Time — s","symbol"=>"⏱️","detail"=>"Second; stopwatch or timer."],
                    ["name"=>"Temperature — K / °C","symbol"=>"🌡️","detail"=>"Kelvin or degree Celsius; thermometer."],
                    ["name"=>"Volume — m³","symbol"=>"🧪","detail"=>"Cubic meter; suitable measuring tool or calculation."]
                ]
            ],
            [
                "title"=>"Record and Analyze Data","art"=>"📊",
                "text"=>"Organize observations in a titled table with labeled columns and units. Repeat trials when appropriate, calculate the mean or range when useful, and choose a suitable graph with a title, labeled axes, units, and a sensible scale.",
                "tip"=>"Check for missing units, unexpected results, and patterns before drawing a conclusion.",
                "formula"=>"Measure → Record → Calculate → Graph",
                "glossary"=>["analyze"=>"Examine data to identify patterns and evidence-based interpretations."]
            ],
            [
                "title"=>"Write a Scientific Conclusion","art"=>"📝",
                "text"=>"Use Claim–Evidence–Reasoning (CER) to explain your findings. Follow the investigation sequence: Aim/Problem → Materials/Equipment → Method/Procedure → Results/Data → Conclusion.",
                "tip"=>"Claim: answer the question. Evidence: give measurements or patterns. Reasoning: explain how the evidence supports your claim.",
                "steps"=>[
                    "Aim or problem: state what you want to find out.",
                    "Hypothesis: write a testable prediction.",
                    "Materials and equipment: list the tools and materials.",
                    "Method or procedure: write clear, repeatable steps.",
                    "Variables: identify what changes, what is measured, and what stays the same.",
                    "Results and data: record actual values in a titled table with headings and units.",
                    "Analysis: compare trials, calculate when appropriate, and graph the data.",
                    "Conclusion: answer the question using claim, evidence, and reasoning."
                ],
                "glossary"=>[
                    "claim"=>"The answer supported by your investigation.",
                    "evidence"=>"Measurements and observations supporting a claim.",
                    "reasoning"=>"An explanation connecting evidence to a claim."
                ]
            ]
        ],
        "quiz"=>[
            ["q"=>"Which variable is deliberately changed?","options"=>["Independent","Dependent","Controlled","Recorded conclusion"],"answer"=>0],
            ["q"=>"What should support a scientific conclusion?","options"=>["Recorded evidence","A guess alone","An unrelated opinion","A preferred answer"],"answer"=>0],
            ["q"=>"What does CER stand for?","options"=>["Claim–Evidence–Reasoning","Count–Estimate–Repeat","Change–Experiment–Ruler","Conclusion–Error–Reading"],"answer"=>0]
        ]
    ]
];

/*
|--------------------------------------------------------------------------
| SESSION COINS
|--------------------------------------------------------------------------
*/

$_SESSION["glame_coins"] = (int)($_SESSION["glame_coins"] ?? 0);
$coinBalanceStmt = @$conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total_coins FROM glame_coins WHERE user_id = ?");
if ($coinBalanceStmt) {
    $coinBalanceStmt->bind_param("i", $userId);
    if ($coinBalanceStmt->execute()) {
        $coinBalanceStmt->bind_result($coinBalanceValue);
        if ($coinBalanceStmt->fetch()) $_SESSION["glame_coins"] = (int)$coinBalanceValue;
    }
    $coinBalanceStmt->close();
}
$_SESSION["glame_coin_awards"] = $_SESSION["glame_coin_awards"] ?? [];

/*
|--------------------------------------------------------------------------
| FIND OR CREATE LESSON DATABASE RECORDS
|--------------------------------------------------------------------------
*/

$lessonIds = [];
$dbWarning = "";

try {
    foreach ($lessons as $number => $lesson) {
        $title = "Lesson " . $number . " – " . $lesson["title"];

        $stmt = $conn->prepare(
            "SELECT id FROM lessons
             WHERE title = ? AND teacher_id IS NULL
             ORDER BY id ASC LIMIT 1"
        );

        if (!$stmt) {
            throw new Exception("Could not prepare lesson lookup.");
        }

        $stmt->bind_param("s", $title);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $description = $lesson["subtitle"];
        $content = $lesson["guide"];
        $category = "Week " . $number;
        $difficulty = $number <= 2 ? "Beginner" : ($number <= 5 ? "Intermediate" : "Advanced");

        if ($found) {
            $lessonId = (int)$found["id"];
            $stmt = $conn->prepare(
                "UPDATE lessons
                 SET description = ?, content = ?, category = ?, difficulty = ?, published = 1
                 WHERE id = ? AND teacher_id IS NULL"
            );

            if (!$stmt) {
                throw new Exception("Could not prepare standard lesson synchronization.");
            }

            $stmt->bind_param("ssssi", $description, $content, $category, $difficulty, $lessonId);

            if (!$stmt->execute()) {
                $stmt->close();
                throw new Exception("Could not update standard lesson information.");
            }

            $stmt->close();
            $lessonIds[$number] = $lessonId;
            continue;
        }

        $stmt = $conn->prepare(
            "INSERT INTO lessons (title, description, content, category, difficulty, published)
             VALUES (?, ?, ?, ?, ?, 1)"
        );

        if (!$stmt) {
            throw new Exception("Could not prepare lesson insertion.");
        }

        $stmt->bind_param("sssss", $title, $description, $content, $category, $difficulty);

        if (!$stmt->execute()) {
            $stmt->close();
            throw new Exception("Could not create lesson record.");
        }

        $lessonIds[$number] = (int)$conn->insert_id;
        $stmt->close();
    }
} catch (Throwable $e) {
    $dbWarning = "Some lesson records could not be synchronized. Check the lessons table.";
}

/*
|--------------------------------------------------------------------------
| LOAD SAVED COMPLETIONS
|--------------------------------------------------------------------------
*/

$completed = [];

try {
    $stmt = $conn->prepare(
        "SELECT lesson_id, completed FROM lesson_progress WHERE user_id = ?"
    );

    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            if ((int)$row["completed"] === 1) {
                $completed[(int)$row["lesson_id"]] = true;
            }
        }

        $stmt->close();
    }
} catch (Throwable $e) {
    $dbWarning = "Lesson completion could not be loaded. Check lesson_progress.";
}

/*
|--------------------------------------------------------------------------
| CURRENT LESSON
|--------------------------------------------------------------------------
*/

$week = max(1, min(8, (int)($_GET["week"] ?? 1)));

if (isset($_GET["lesson_id"])) {
    $requestedId = (int)$_GET["lesson_id"];

    foreach ($lessonIds as $number => $id) {
        if ($id === $requestedId) {
            $week = $number;
            break;
        }
    }
}

glameRequireSessionAccess($conn, (int)$userId, (int)$week, "Lessons");

$current = $lessons[$week];
$currentId = $lessonIds[$week] ?? 0;
$isCompleted = $currentId > 0 && isset($completed[$currentId]);

/* Published lessons created by this student's assigned teacher. */
$teacherPublishedLessons = [];
$studentTeacherId = 0;
$teacherLookupStmt = @$conn->prepare("SELECT teacher_id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
if ($teacherLookupStmt) {
    $teacherLookupStmt->bind_param("i", $userId);
    $teacherLookupStmt->execute();
    $teacherLookupStmt->bind_result($studentTeacherIdValue);
    if ($teacherLookupStmt->fetch()) $studentTeacherId = (int)$studentTeacherIdValue;
    $teacherLookupStmt->close();
}
if ($studentTeacherId > 0) {
    $publishedColResult = @$conn->query("SHOW COLUMNS FROM lessons LIKE 'published'");
    if ($publishedColResult && $publishedColResult->num_rows > 0) {
        $publishedLessonStmt = @$conn->prepare("SELECT id, title, description, category, difficulty FROM lessons WHERE teacher_id = ? AND published = 1 ORDER BY id DESC");
        if ($publishedLessonStmt) {
            $publishedLessonStmt->bind_param("i", $studentTeacherId);
            $publishedLessonStmt->execute();
            $publishedLessonRows = $publishedLessonStmt->get_result();
            while ($publishedLessonRows && ($publishedLessonRow = $publishedLessonRows->fetch_assoc())) {
                $publishedLessonRow["completed"] = false;
                $teacherPublishedLessons[] = $publishedLessonRow;
            }
            $publishedLessonStmt->close();
        }
        if ($teacherPublishedLessons) {
            $teacherLessonProgressStmt = @$conn->prepare("SELECT lesson_id, completed FROM lesson_progress WHERE user_id = ?");
            if ($teacherLessonProgressStmt) {
                $teacherLessonProgressStmt->bind_param("i", $userId);
                $teacherLessonProgressStmt->execute();
                $teacherLessonProgressRows = $teacherLessonProgressStmt->get_result();
                $teacherCompletedMap = [];
                while ($teacherLessonProgressRows && ($teacherProgressRow = $teacherLessonProgressRows->fetch_assoc())) {
                    if ((int)$teacherProgressRow["completed"] === 1) $teacherCompletedMap[(int)$teacherProgressRow["lesson_id"]] = true;
                }
                foreach ($teacherPublishedLessons as &$teacherPublishedLesson) {
                    $teacherPublishedLesson["completed"] = isset($teacherCompletedMap[(int)$teacherPublishedLesson["id"]]);
                }
                unset($teacherPublishedLesson);
                $teacherLessonProgressStmt->close();
            }
        }
    }
}

$flash = "";
$flashType = "success";

/*
|--------------------------------------------------------------------------
| QUICK CHECK AND COMPLETION SAVING
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_quick_check"])) {
    $week = max(1, min(8, (int)($_POST["week"] ?? 1)));
    $current = $lessons[$week];
    $currentId = $lessonIds[$week] ?? 0;
    $answers = $_POST["answers"] ?? [];
    $score = 0;

    foreach ($current["quiz"] as $index => $question) {
        $answer = isset($answers[$index]) ? (int)$answers[$index] : -1;

        if ($answer === (int)$question["answer"]) {
            $score++;
        }
    }

    $csrfOk = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"])
        && hash_equals($csrfToken, $_POST["csrf_token"]);

    $requiredScore = 2;
    $totalQuestions = count($current["quiz"]);

    // Keep every Quick Check attempt in the structured learning record.
    if ($csrfOk) {
        $quickAnswersJson = json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($quickAnswersJson === false) $quickAnswersJson = "[]";
        $quickAttempt = @$conn->prepare(
            "INSERT INTO glame_quickcheck_attempts (user_id, session_id, answers_json, score, max_score, attempted_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        if ($quickAttempt) {
            $quickAttempt->bind_param("iisii", $userId, $week, $quickAnswersJson, $score, $totalQuestions);
            @$quickAttempt->execute();
            $quickAttempt->close();
        }
    }

    if (!$csrfOk) {
        $flash = "Your session check failed, so nothing was saved. Please open the Quick Check and submit it again.";
        $flashType = "error";
    } elseif ($score < $requiredScore) {
        $flash = "You scored {$score}/{$totalQuestions}. Review the cards and try again.";
        $flashType = "error";
    } elseif ($currentId <= 0) {
        $flash = "The lesson record is unavailable. Check your lessons table.";
        $flashType = "error";
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT id FROM lesson_progress
                 WHERE user_id = ? AND lesson_id = ? LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception("Could not check saved progress.");
            }

            $stmt->bind_param("ii", $userId, $currentId);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {
                $stmt = $conn->prepare(
                    "UPDATE lesson_progress
                     SET completed = 1, completed_at = NOW()
                     WHERE user_id = ? AND lesson_id = ?"
                );
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO lesson_progress
                     (user_id, lesson_id, completed, completed_at)
                     VALUES (?, ?, 1, NOW())"
                );
            }

            if (!$stmt) {
                throw new Exception("Could not prepare progress saving.");
            }

            $stmt->bind_param("ii", $userId, $currentId);

            if (!$stmt->execute()) {
                $stmt->close();
                throw new Exception("Could not save lesson completion.");
            }

            $stmt->close();

            $lessonPercentage = $totalQuestions > 0 ? round(($score / $totalQuestions) * 100, 2) : 0;
            if (function_exists("glameMarkStepProgress")) {
                glameMarkStepProgress($conn, (int)$userId, (int)$week, "L", (float)$lessonPercentage);
            }

            $wasCompleted = isset($completed[$currentId]);
            $completed[$currentId] = true;
            $isCompleted = true;

            if (!$wasCompleted && empty($_SESSION["glame_coin_awards"][$currentId])) {
                $_SESSION["glame_coins"] += 10;
                $_SESSION["glame_coin_awards"][$currentId] = true;
            }

            // Persist the learning reward once per learner and session.
            $coinExists = false;
            $coinCheck = @$conn->prepare(
                "SELECT id FROM glame_coins
                 WHERE user_id = ? AND session_id = ? AND reason = 'Lesson completion reward'
                 LIMIT 1"
            );
            if ($coinCheck) {
                $coinCheck->bind_param("ii", $userId, $week);
                if ($coinCheck->execute()) {
                    $coinCheck->store_result();
                    $coinExists = $coinCheck->num_rows > 0;
                }
                $coinCheck->close();
            }
            if (!$coinExists) {
                $coinAmount = 10;
                $coinReason = "Lesson completion reward";
                $coinSave = @$conn->prepare(
                    "INSERT INTO glame_coins (user_id, session_id, amount, reason, created_at)
                     VALUES (?, ?, ?, ?, NOW())"
                );
                if ($coinSave) {
                    $coinSave->bind_param("iiis", $userId, $week, $coinAmount, $coinReason);
                    @$coinSave->execute();
                    $coinSave->close();
                }
            }

            $completedCount = 0;

            foreach ($lessonIds as $id) {
                if (isset($completed[$id])) {
                    $completedCount++;
                }
            }

            $percent = (int)round(($completedCount / 8) * 100);

            /*
             * Update student_progress when its expected columns exist.
             * Lesson completion is preserved even if this summary update fails.
             */
            try {
                $stmt = $conn->prepare(
                    "SELECT user_id FROM student_progress WHERE user_id = ? LIMIT 1"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $summaryExists = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($summaryExists) {
                        $stmt = $conn->prepare(
                            "UPDATE student_progress
                             SET overall_progress = ?,
                                 recent_activity = 'Completed lesson'
                             WHERE user_id = ?"
                        );

                        if ($stmt) {
                            $stmt->bind_param("ii", $percent, $userId);
                            $stmt->execute();
                            $stmt->close();
                        }
                    } else {
                        $stmt = $conn->prepare(
                            "INSERT INTO student_progress
                             (user_id, overall_progress, recent_activity)
                             VALUES (?, ?, 'Completed lesson')"
                        );

                        if ($stmt) {
                            $stmt->bind_param("ii", $userId, $percent);
                            $stmt->execute();
                            $stmt->close();
                        }
                    }
                }
            } catch (Throwable $e) {
                // Optional progress summary update.
            }

            $flash = "Great work! You passed the Quick Check and unlocked MEASURE for this lesson.";
            $flashType = "success";
        } catch (Throwable $e) {
            $flash = "Completion could not be saved. Check the lesson_progress table columns.";
            $flashType = "error";
        }
    }

    $current = $lessons[$week];
    $currentId = $lessonIds[$week] ?? 0;
}

$completedCount = 0;

foreach ($lessonIds as $id) {
    if (isset($completed[$id])) {
        $completedCount++;
    }
}

$progressPercent = (int)round(($completedCount / 8) * 100);

/*
|--------------------------------------------------------------------------
| HEADER / SIDEBAR PROFILE PHOTO (same lookup and rules as index.php)
|--------------------------------------------------------------------------
*/
$userProfilePic = "";
if ($userId) {
    $profileStmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
    if ($profileStmt) {
        $profileStmt->bind_param("i", $userId);
        if ($profileStmt->execute()) {
            $profileResult = $profileStmt->get_result();
            if ($profileResult && ($profileRow = $profileResult->fetch_assoc())) {
                $candidatePic = trim((string)($profileRow["profile_pic"] ?? ""));
                // Only allow a local relative image path from the app.
                if ($candidatePic !== "" && !preg_match('~^(?:https?:)?//~i', $candidatePic)
                    && strpos($candidatePic, "..") === false && strpos($candidatePic, "\0") === false) {
                    $userProfilePic = $candidatePic;
                }
            }
        }
        $profileStmt->close();
    }
}

$profileInitial = strtoupper(substr(trim((string)$userName), 0, 1));
if ($profileInitial === "") { $profileInitial = "S"; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GLAME | Interactive Lessons</title>
<link rel="stylesheet" href="assets/css/glame-mobile.css?v=1">
<style id="glame-lessons-theme">
/* =========================================================
   GLAME — Interactive Lessons
   One consolidated stylesheet. Header, menu button, sidebar,
   overlay, colors and sizing follow the final effective
   styles of index.php (cream/white shell, navy text, teal
   accents, white cards with soft borders).
========================================================= */

/* ---------- Design tokens (taken from index.php) ---------- */
:root {
    --ink: #17283f;
    --muted: #64748b;
    --navy: #1c304b;
    --blue: #294866;
    --teal: #55bcae;
    --teal-dark: #218d87;
    --white: #ffffff;
    --border: #dce5ee;
    --border-soft: #e9eef3;
    --surface: #fbfcfd;
    --tint: #eef8f6;
    --tint-border: #d9efea;
    --danger: #b64d4d;
    --shadow: 0 10px 28px rgba(23, 40, 63, .075);
    --shadow-sm: 0 7px 20px rgba(23, 40, 63, .055);
    --header-h: 76px;
    --menu-size: 42px;
    --sidebar-w: min(300px, 84vw);
}

/* ---------- Base ---------- */
*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; background: #f3f6fa; }
body {
    margin: 0;
    min-height: 100vh;
    background: linear-gradient(135deg, #f5f7fb 0%, #edf3f7 100%);
    color: var(--ink);
    font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
    font-size: 16px;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
}
html, body { max-width: 100%; overflow-x: hidden; }
button, select, input { font: inherit; }
button, a { cursor: pointer; -webkit-tap-highlight-color: transparent; }
a { text-decoration: none; color: inherit; }
img { max-width: 100%; }
:focus-visible { outline: 3px solid var(--teal); outline-offset: 3px; }

/* ---------- Header ---------- */
.top-header {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
    height: var(--header-h);
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, .96);
    color: var(--ink);
    border-bottom: 1px solid var(--border);
    box-shadow: 0 4px 18px rgba(23, 40, 63, .045);
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
}
.top-header .brand {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-align: center;
}
.top-header .brand-logo {
    width: 44px; height: 44px;
    padding: 5px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eef5f8;
    border: 1px solid #d7e3ea;
    border-radius: 15px;
}
.top-header .brand-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
.top-header .brand-text { text-align: center; min-width: 0; }
.top-header .brand-name {
    font-size: 22px;
    font-weight: 850;
    letter-spacing: 1.5px;
    line-height: 1.25;
    color: #218d87; /* fallback when background-clip:text is unsupported */
    background: linear-gradient(90deg, #1685d1, #218d87, #7b55cf);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}
.top-header .brand-subtitle {
    margin-top: 2px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .7px;
    line-height: 1.4;
    color: var(--muted);
}
.top-header .header-actions {
    position: absolute;
    right: 22px;
    display: flex;
    align-items: center;
    gap: 9px;
}
.top-header .header-button {
    width: 39px; height: 39px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 0;
    font-size: 19px;
    color: var(--navy);
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 13px;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}
.top-header .header-button:hover {
    background: #e5f4f1;
    border-color: #c7e6e0;
    transform: translateY(-1px);
}
.top-header .header-profile-avatar {
    width: 42px; height: 42px;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(135deg, #218d87, #6bc7b6);
    border: 2px solid #d9e8eb;
    border-radius: 50%;
}
.top-header .header-profile-avatar:hover { background: linear-gradient(135deg, #218d87, #6bc7b6); }
.header-profile-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }

/* ---------- Menu button (hamburger / close) ---------- */
.index-menu-button {
    position: fixed;
    top: calc((var(--header-h) - var(--menu-size)) / 2);
    left: 16px;
    z-index: 1200;
    width: var(--menu-size);
    height: var(--menu-size);
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: 800;
    line-height: 1;
    color: #172b43;
    background: linear-gradient(135deg, #d5eaf5 0%, #63c5b5 100%);
    border: 1px solid rgba(23, 43, 67, .18);
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(23, 43, 67, .18);
    transition: background .2s ease, box-shadow .2s ease;
}
.index-menu-button::after { content: ""; position: absolute; inset: -4px; } /* larger tap area */
.index-menu-button:hover {
    color: #10263b;
    background: linear-gradient(135deg, #b9dfed 0%, #42b6a7 100%);
    box-shadow: 0 5px 14px rgba(23, 43, 67, .22);
}

/* ---------- Sidebar ---------- */
.index-sidebar {
    position: fixed;
    top: var(--header-h);
    left: 0;
    z-index: 1150;
    width: var(--sidebar-w);
    height: calc(100vh - var(--header-h));
    height: calc(100dvh - var(--header-h));
    padding: 22px 16px 26px;
    overflow-y: auto;
    overscroll-behavior: contain;
    background: #fff;
    color: var(--ink);
    border-right: 1px solid var(--border);
    border-radius: 0 18px 0 0;
    box-shadow: 12px 0 32px rgba(23, 40, 63, .08);
    transform: translateX(-105%);
    visibility: hidden;
    transition: transform .28s ease, visibility .28s ease;
}
.index-sidebar.open { transform: translateX(0); visibility: visible; }
.index-sidebar .sidebar-title {
    margin: 10px 12px 12px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #8493a4;
}
.index-sidebar .sidebar-link {
    min-height: 46px;
    padding: 12px 14px;
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    font-weight: 650;
    color: #475a70;
    border: 1px solid transparent;
    border-radius: 11px;
    transition: all .2s ease;
}
.index-sidebar .sidebar-link:hover {
    color: var(--teal-dark);
    background: var(--tint);
    border-color: var(--tint-border);
    transform: translateX(2px);
}
.index-sidebar .sidebar-link.active {
    color: #fff;
    background: linear-gradient(110deg, var(--navy), #315a70);
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}
.index-sidebar .sidebar-link-icon { width: 25px; text-align: center; font-size: 17px; }
.index-sidebar .sidebar-logout {
    display: block;
    margin-top: 8px;
    padding: 10px 12px;
    font-size: 14px;
    font-weight: 600;
    color: var(--danger);
    border: 1px solid transparent;
    border-radius: 10px;
}
.index-sidebar .sidebar-logout:hover { background: #fff1f0; border-color: #f8dedd; }
.index-sidebar .sidebar-profile {
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid var(--border-soft);
}
.sidebar-profile-link { display: block; color: inherit; border-radius: 14px; }
.index-sidebar .sidebar-profile-user {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 8px;
    padding: 12px;
    background: #f7f9fb;
    border-radius: 12px;
}
.sidebar-profile-link:hover .sidebar-profile-user { background: #eefaf8; }
.index-sidebar .sidebar-avatar {
    width: 42px; height: 42px;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 16px;
    font-weight: 800;
    color: var(--teal-dark);
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    border: 1px solid #d6e8e5;
    border-radius: 50%;
}
.index-sidebar .sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
.index-sidebar .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.index-sidebar .sidebar-user-info strong { font-size: 14px; color: var(--ink); overflow-wrap: anywhere; }
.index-sidebar .sidebar-user-info span { font-size: 12px; color: var(--muted); }

/* ---------- Overlay (starts below the header) ---------- */
.index-sidebar-overlay {
    position: fixed;
    inset: var(--header-h) 0 0 0;
    z-index: 1100;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
    opacity: 0;
    pointer-events: none;
    transition: opacity .25s ease;
}
.index-sidebar-overlay.show { opacity: 1; pointer-events: auto; }

/* ---------- Page frame ---------- */
.index-main-content {
    margin-top: var(--header-h);
    min-height: calc(100vh - var(--header-h));
    padding: 30px 28px 48px;
}
.index-content-container { width: 100%; max-width: 1160px; margin: 0 auto; }

/* ---------- Page header card ---------- */
.index-page-header {
    position: relative;
    overflow: hidden;
    margin-bottom: 18px;
    padding: 20px 22px;
    text-align: center;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: var(--shadow);
}
.index-page-header::before {
    content: "";
    position: absolute;
    top: -100px; right: 8%;
    width: 170px; height: 170px;
    border: 25px solid rgba(33, 141, 135, .08);
    border-radius: 50%;
    pointer-events: none;
}
.index-page-header h1 {
    position: relative;
    margin: 0 0 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    font-size: clamp(22px, 3vw, 28px);
    font-weight: 800;
    letter-spacing: -.5px;
    line-height: 1.2;
    color: var(--ink);
}
.index-page-header p { position: relative; margin: 0; font-size: 14px; line-height: 1.6; color: var(--muted); }

/* ---------- Flash messages ---------- */
.flash { margin-bottom: 16px; padding: 13px 15px; border-radius: 14px; font-size: 13px; line-height: 1.6; }
.flash.success { background: var(--tint); color: var(--ink); border: 1px solid var(--tint-border); }
.flash.error { background: #fff1f0; color: var(--danger); border: 1px solid #f8dedd; }

/* ---------- Intro banner (index "welcome" style) ---------- */
.intro-banner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: clamp(20px, 3.5vw, 30px);
    color: #fff;
    background: linear-gradient(118deg, #1c304b 0%, #294d67 58%, #258f8a 100%);
    border: 1px solid rgba(255, 255, 255, .16);
    border-radius: 22px;
    box-shadow: 0 14px 34px rgba(28, 48, 75, .17);
}
.intro-banner::before {
    content: "";
    position: absolute;
    top: -88px; right: -65px;
    width: 210px; height: 210px;
    background: rgba(255, 255, 255, .07);
    border: 1px solid rgba(255, 255, 255, .12);
    border-radius: 50%;
    pointer-events: none;
}
.intro-banner > * { position: relative; z-index: 1; }
.intro-main { min-width: 0; flex: 1; }
.eyebrow { font-size: 11px; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase; color: #77c9b9; }
.intro-banner h2 {
    margin: 8px 0;
    font-size: clamp(21px, 3vw, 28px);
    font-weight: 800;
    letter-spacing: -.5px;
    line-height: 1.2;
    color: #fff;
}
.intro-banner p { max-width: 680px; margin: 0; font-size: 14px; line-height: 1.7; color: #e2edf3; }
.overall-progress { max-width: 420px; margin-top: 16px; }
.overall-label { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px; font-size: 12px; font-weight: 800; color: #e2edf3; }
.overall-bar { height: 8px; overflow: hidden; background: rgba(255, 255, 255, .2); border-radius: 99px; }
.overall-bar span { display: block; height: 100%; background: linear-gradient(90deg, #77c9b9, #d9f3ee); border-radius: 99px; }
.coin-box {
    min-width: 104px;
    padding: 13px;
    text-align: center;
    background: rgba(255, 255, 255, .12);
    border: 1px solid rgba(255, 255, 255, .22);
    border-radius: 18px;
}
.coin-number { font-size: 24px; font-weight: 800; color: #fff; }
.coin-caption { margin-top: 4px; font-size: 10px; font-weight: 700; letter-spacing: .7px; color: #e2edf3; }

/* ---------- Learning-step tracker ---------- */
.tracker { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 9px; margin: 16px 0 18px; }
.tracker-item {
    min-width: 0;
    min-height: 46px;
    padding: 11px 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 800;
    color: var(--muted);
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 13px;
    transition: all .2s ease;
}
a.tracker-item:hover { color: var(--teal-dark); background: var(--tint); border-color: var(--tint-border); }
.tracker-item.active { color: var(--teal-dark); background: #e9f6f3; border-color: #c7e5df; }
.tracker-icon { font-size: 17px; }

/* ---------- Teacher-published lessons ---------- */
.teacher-section { margin: 0 0 18px; padding: 18px; background: #fff; border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm); }
.teacher-section h2 { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: var(--ink); }
.teacher-section > p { margin: 0 0 14px; font-size: 14px; color: var(--muted); }
.teacher-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; }
.teacher-card { display: flex; flex-direction: column; gap: 8px; padding: 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; }
.teacher-card h3 { margin: 0; font-size: 15px; font-weight: 800; color: var(--ink); overflow-wrap: anywhere; }
.teacher-card p { margin: 0; font-size: 13px; line-height: 1.6; color: var(--muted); overflow-wrap: anywhere; }
.teacher-card .pill-row { display: flex; flex-wrap: wrap; gap: 6px; }
.teacher-card .btn { margin-top: auto; align-self: flex-start; }
.pill { display: inline-flex; align-items: center; padding: 4px 10px; font-size: 11px; font-weight: 800; color: #475a70; background: #f0f5f8; border: 1px solid #dbe5ec; border-radius: 99px; }
.pill.ok { color: #16734a; background: #e7f8ee; border-color: #c4ead4; }

/* ---------- Lesson switcher ---------- */
.lesson-switcher {
    display: flex;
    gap: 9px;
    margin-bottom: 8px;
    padding: 2px 2px 12px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
}
.lesson-chip {
    flex: 0 0 auto;
    min-height: 44px;
    padding: 10px 14px;
    display: inline-flex;
    align-items: center;
    font-size: 13px;
    font-weight: 800;
    color: #475a70;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 11px;
    transition: all .2s ease;
}
.lesson-chip:hover { color: var(--teal-dark); background: var(--tint); border-color: var(--tint-border); }
.lesson-chip.done { background: var(--tint); border-color: #c7e5df; }
.lesson-chip.active {
    color: #fff;
    background: linear-gradient(110deg, var(--navy), #315a70);
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}

/* ---------- Lesson screen ---------- */
.lesson-screen { overflow: hidden; background: #fff; border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow); }
.lesson-head { padding: 18px 20px 14px; display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 10px 16px; }
.lesson-head > div { min-width: 0; }
.screen-meta { font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--teal-dark); }
.lesson-head h2 { margin: 4px 0 4px; font-size: clamp(20px, 3vw, 26px); font-weight: 800; letter-spacing: -.35px; line-height: 1.25; color: var(--ink); }
.lesson-sub { margin: 0; font-size: 14px; line-height: 1.6; color: var(--muted); }
.status-pill { flex: 0 0 auto; padding: 7px 12px; font-size: 12px; font-weight: 800; color: #475a70; background: #f0f5f8; border: 1px solid #dbe5ec; border-radius: 99px; }
.status-pill.done { color: #16734a; background: #e7f8ee; border-color: #c4ead4; }

.screen-toolbar { padding: 10px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; background: var(--surface); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); }
.toolbar-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
.small-control {
    min-height: 40px;
    padding: 8px 12px;
    font-size: 13px;
    font-weight: 800;
    color: var(--navy);
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 11px;
    transition: background .2s ease, border-color .2s ease;
}
.small-control:hover { background: #e5f4f1; border-color: #c7e6e0; }
select.small-control { background: #fff; border: 1px solid #c3d2de; }
select.small-control:focus { border-color: var(--teal-dark); }
.language-notice { margin: 0; padding: 11px 18px; font-size: 13px; line-height: 1.65; color: #475a70; background: #fff8e6; border-bottom: 1px solid #f1e2b6; }
.language-notice[hidden] { display: none; }
.language-notice p { margin: 0 0 4px; }
.language-notice p:last-child { margin: 0; }

.lesson-progress { height: 6px; background: #e7eef2; }
.lesson-progress span { display: block; height: 100%; background: linear-gradient(90deg, #218d87, #65c6b3); transition: width .25s ease; }
.card-nav { display: flex; gap: 7px; padding: 12px 18px 0; overflow-x: auto; scrollbar-width: thin; -webkit-overflow-scrolling: touch; }
.card-nav button {
    flex: 0 0 auto;
    min-width: 40px;
    min-height: 40px;
    padding: 0 10px;
    font-size: 13px;
    font-weight: 800;
    color: #475a70;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    transition: all .2s ease;
}
.card-nav button:hover { background: var(--tint); border-color: var(--tint-border); }
.card-nav button.seen { color: var(--teal-dark); background: #f3fbf9; border-color: #c7e5df; }
.card-nav button.active { color: #fff; background: linear-gradient(110deg, var(--navy), #315a70); border-color: transparent; }

.lesson-content { display: grid; grid-template-columns: minmax(0, 1fr) minmax(250px, 310px); gap: 22px; padding: 18px 22px 22px; }
.card-area { min-width: 0; }
.card-counter { font-size: 11px; font-weight: 800; letter-spacing: 1.3px; text-transform: uppercase; color: var(--teal-dark); }
.card-title { margin: 6px 0 14px; font-size: clamp(21px, 3vw, 27px); font-weight: 800; letter-spacing: -.35px; line-height: 1.25; color: var(--ink); }
.illustration {
    min-height: 140px;
    margin-bottom: 16px;
    padding: 16px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 8px;
    text-align: center;
    background: linear-gradient(145deg, #f5fbfa, #f7faff);
    border: 1px solid #dce9e8;
    border-radius: 16px;
}
.illustration-art { font-size: 58px; line-height: 1.1; }
.illustration-caption { max-width: 520px; font-size: 13px; line-height: 1.6; color: var(--muted); }
.card-text { font-size: 16px; line-height: 1.8; color: #3d5068; white-space: pre-line; overflow-wrap: anywhere; }
.card-tip {
    margin-top: 16px;
    padding: 13px 15px;
    font-size: 14px;
    line-height: 1.75;
    color: #3d5068;
    background: var(--tint);
    border-left: 4px solid var(--teal);
    border-radius: 0 12px 12px 0;
    overflow-wrap: anywhere;
}
.card-tip:empty { display: none; }
.card-tip strong { color: var(--ink); }
.interactive-area { min-width: 0; max-width: 100%; margin-top: 16px; }
.interactive-area:empty { display: none; }

/* Interactive pieces generated by the lesson script */
.example-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 9px; }
.example-button {
    min-height: 88px;
    padding: 13px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    text-align: left;
    color: var(--ink);
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 13px;
    transition: all .2s ease;
}
.example-button:hover, .example-button.selected { background: var(--tint); border-color: #c7e5df; }
.example-button.selected { box-shadow: inset 0 0 0 1px #8fd0c4; }
.example-symbol { font-size: 24px; }
.example-name { font-size: 14px; font-weight: 800; line-height: 1.45; }
.example-detail {
    display: none;
    margin-top: 11px;
    padding: 13px 15px;
    font-size: 14px;
    line-height: 1.75;
    color: #3d5068;
    background: var(--tint);
    border: 1px solid var(--tint-border);
    border-radius: 12px;
    overflow-wrap: anywhere;
}
.example-detail.show { display: block; }
.example-detail strong { color: var(--ink); }
.table-wrap { width: 100%; overflow-x: auto; margin-top: 4px; border: 1px solid var(--border); border-radius: 14px; }
.unit-table { width: 100%; min-width: 320px; font-size: 14px; border-collapse: collapse; }
.unit-table caption { padding: 10px 12px; text-align: left; font-size: 13px; font-weight: 800; color: var(--ink); background: var(--surface); }
.unit-table th { text-align: left; font-weight: 800; color: #fff; background: var(--navy); }
.unit-table th, .unit-table td { padding: 11px 12px; border-bottom: 1px solid var(--border); }
.unit-table tbody tr:last-child td { border-bottom: 0; font-weight: 800; background: var(--tint); }
.table-note { margin: 8px 2px 0; font-size: 12px; color: var(--muted); }
.ruler-wrap { width: 100%; overflow-x: auto; padding: 10px 0; }
.ruler { display: flex; align-items: flex-start; width: 440px; min-width: 440px; height: 80px; padding: 8px 10px; background: #fff0bd; border: 1px solid #c99d45; border-radius: 5px; }
.ruler-tick { position: relative; flex: 1; height: 45px; border-left: 1px solid #7b6330; cursor: pointer; }
.ruler-tick.major { height: 58px; border-left: 2px solid #664e24; }
.ruler-tick span { position: absolute; top: 59px; left: -4px; font-size: 10px; }
.zoom-row { display: flex; align-items: center; gap: 10px; margin-top: 10px; font-size: 13px; color: var(--muted); }
.zoom-row input { flex: 1; min-height: 32px; accent-color: var(--teal-dark); }
.formula-box {
    margin: 12px 0;
    padding: 16px;
    text-align: center;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.8;
    color: var(--ink);
    background: var(--tint);
    border: 1px solid var(--tint-border);
    border-radius: 14px;
    white-space: pre-line;
    overflow-wrap: anywhere;
}
.steps-list { display: grid; gap: 9px; margin-top: 12px; }
.step-row { padding: 12px; display: flex; align-items: flex-start; gap: 10px; font-size: 14px; line-height: 1.7; color: #3d5068; background: #f7f9fb; border-radius: 12px; overflow-wrap: anywhere; }
.step-number { width: 26px; height: 26px; flex-shrink: 0; display: grid; place-items: center; font-size: 13px; font-weight: 800; color: var(--teal-dark); background: #e9f6f3; border-radius: 50%; }

/* ---------- Guide panel and voice controls ---------- */
.guide-panel { align-self: start; padding: 16px; background: var(--surface); border: 1px solid var(--border); border-radius: 16px; }
.guide-avatar {
    width: 76px; height: 76px;
    margin: 0 auto 10px;
    display: grid;
    place-items: center;
    font-size: 42px;
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    border: 4px solid #fff;
    border-radius: 50%;
    box-shadow: 0 5px 14px rgba(23, 40, 63, .08);
}
.guide-name { text-align: center; font-size: 14px; font-weight: 800; color: var(--ink); }
.speech-bubble { margin-top: 12px; padding: 13px; font-size: 14px; line-height: 1.7; color: #3d5068; background: #fff; border: 1px solid var(--tint-border); border-radius: 14px; overflow-wrap: anywhere; }
.voice-box { margin-top: 14px; padding: 12px; background: #fff; border: 1px solid var(--border); border-radius: 14px; }
.voice-title { margin-bottom: 9px; font-size: 12px; font-weight: 800; color: var(--ink); }
.voice-buttons { display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 7px; }
.voice-btn {
    min-height: 44px;
    padding: 8px 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: 13px;
    font-weight: 800;
    color: var(--navy);
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 11px;
    transition: background .2s ease, border-color .2s ease, opacity .2s ease;
}
.voice-btn:hover:not(:disabled) { background: #e5f4f1; border-color: #c7e6e0; }
.voice-btn.primary { color: #102c3b; background: linear-gradient(105deg, #d9edf0, #59bfae); border-color: transparent; }
.voice-btn.primary:hover:not(:disabled) { background: linear-gradient(105deg, #cbe7e9, #43ad9d); }
.voice-btn:disabled { opacity: .45; cursor: not-allowed; }
.voice-status { min-height: 20px; margin-top: 9px; font-size: 12px; line-height: 1.55; color: var(--muted); overflow-wrap: anywhere; }
.voice-status.error { color: var(--danger); }
.voice-status.ok { color: var(--teal-dark); }
.voice-progress { height: 4px; margin-top: 8px; overflow: hidden; background: #e7eef2; border-radius: 99px; opacity: 0; transition: opacity .2s ease; }
.voice-progress.active { opacity: 1; }
.voice-progress span { display: block; width: 0; height: 100%; background: var(--teal-dark); transition: width .25s ease; }
.lock-note { margin-top: 12px; font-size: 13px; line-height: 1.7; color: var(--muted); }
.lock-note.done { color: #16734a; font-weight: 700; }

/* ---------- Footer controls and buttons ---------- */
.screen-footer { padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: var(--surface); border-top: 1px solid var(--border-soft); }
.footer-side { display: flex; align-items: center; gap: 9px; }
.btn {
    min-height: 44px;
    padding: 10px 16px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: .1px;
    text-align: center;
    color: var(--navy);
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 11px;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}
.btn:hover { background: #e5f4f1; border-color: #c7e6e0; transform: translateY(-1px); }
.btn.primary { color: #102c3b; background: linear-gradient(105deg, #d9edf0, #59bfae); border-color: transparent; }
.btn.primary:hover { background: linear-gradient(105deg, #cbe7e9, #43ad9d); }
.btn:disabled { opacity: .45; cursor: not-allowed; transform: none; }

/* ---------- Next steps / completion state ---------- */
.next-steps { margin-top: 16px; padding: 18px; background: #fff; border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm); }
.next-steps.complete { background: linear-gradient(135deg, #f1fbf8, #eef6fb); border-color: #c7e5df; }
.next-steps h3 { margin: 0 0 4px; font-size: 17px; font-weight: 800; color: var(--ink); }
.next-steps > p { margin: 0 0 14px; font-size: 14px; line-height: 1.65; color: var(--muted); }
.lesson-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.bottom-note { padding: 18px 0 0; text-align: center; font-size: 12px; line-height: 1.7; color: var(--muted); }
.noscript-note { margin: 16px; padding: 14px; font-size: 14px; color: var(--danger); background: #fff1f0; border: 1px solid #f8dedd; border-radius: 12px; }
.js-error { margin: 16px; padding: 14px; font-size: 14px; color: var(--danger); background: #fff1f0; border: 1px solid #f8dedd; border-radius: 12px; }

/* ---------- Modals ---------- */
.modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
}
.modal-backdrop.open { display: flex; }
.modal {
    width: min(600px, 100%);
    max-height: 90vh;
    max-height: 90dvh;
    padding: 22px;
    overflow: auto;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: 0 14px 34px rgba(28, 48, 75, .17);
}
.modal h2 { margin: 0 0 8px; font-size: 20px; font-weight: 800; letter-spacing: -.3px; color: var(--ink); }
.modal-sub { margin: 0; font-size: 14px; line-height: 1.7; color: var(--muted); }
.quiz-question { min-width: 0; margin: 16px 0; padding: 13px; border: 1px solid var(--border); border-radius: 13px; }
.quiz-question legend { padding: 0 5px; font-size: 15px; font-weight: 800; line-height: 1.6; color: var(--ink); }
.quiz-option { min-height: 44px; padding: 10px; display: flex; align-items: flex-start; gap: 10px; font-size: 14px; line-height: 1.5; color: #3d5068; border-radius: 10px; transition: background .2s ease; }
.quiz-option:hover { background: var(--tint); }
.quiz-option input { width: 18px; height: 18px; margin-top: 2px; flex: 0 0 auto; accent-color: var(--teal-dark); }
.modal-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 9px; margin-top: 18px; }
.glossary-modal { width: min(440px, 100%); }
.glossary-item { margin-top: 12px; padding: 12px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }
.glossary-item strong { font-size: 15px; color: var(--ink); }
.glossary-item p { margin: 7px 0; font-size: 14px; line-height: 1.6; color: #3d5068; }

/* ---------- Tablet / small laptop ---------- */
@media (max-width: 1100px) {
    .lesson-content { grid-template-columns: minmax(0, 1fr) 250px; gap: 16px; padding: 16px 18px 18px; }
}
@media (max-width: 900px) {
    .top-header .brand-name { font-size: 19px; }
    .top-header .header-actions { right: 12px; }
    .index-main-content { padding: 24px 18px 38px; }
    .lesson-content { grid-template-columns: 1fr; }
    .guide-panel { display: grid; grid-template-columns: 76px minmax(0, 1fr); gap: 12px; align-items: center; }
    .guide-avatar { width: 66px; height: 66px; margin: 0; font-size: 36px; }
    .guide-name { text-align: left; }
    .speech-bubble, .voice-box, .lock-note { grid-column: 1 / -1; margin-top: 0; }
}

/* ---------- Phones ---------- */
@media (max-width: 650px) {
    :root { --header-h: 66px; --menu-size: 38px; }
    .top-header { padding: 8px 10px 8px 60px; }
    .top-header .brand { left: 60px; right: 92px; transform: none; justify-content: flex-start; gap: 7px; }
    .top-header .brand-logo { width: 37px; height: 37px; padding: 4px; border-radius: 13px; }
    .top-header .brand-name { font-size: 17px; }
    .top-header .brand-subtitle { font-size: 8px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .top-header .header-actions { right: 9px; gap: 5px; }
    .top-header .header-button { width: 34px; height: 34px; }
    .top-header .header-profile-avatar { width: 34px; height: 34px; }
    .index-menu-button { left: 10px; }
    .index-main-content { padding: 18px 12px 30px; }
    .index-page-header { padding: 16px; margin-bottom: 14px; }
    .index-page-header h1 { font-size: 21px; }
    .index-page-header p { font-size: 13px; }
    .intro-banner { align-items: flex-start; padding: 18px; }
    .intro-banner p { font-size: 13px; }
    .coin-box { min-width: 76px; padding: 10px 7px; }
    .coin-number { font-size: 20px; }
    .tracker { gap: 5px; }
    .tracker-item { flex-direction: column; gap: 3px; padding: 8px 2px; font-size: 10.5px; text-align: center; }
    .lesson-head { padding: 16px 14px 12px; }
    .screen-toolbar { padding: 10px 12px; justify-content: stretch; }
    .toolbar-controls { width: 100%; }
    .toolbar-controls select.small-control { flex: 1 1 100%; }
    .toolbar-controls .small-control { flex: 1 1 auto; }
    .language-notice { padding: 10px 12px; }
    .card-nav { padding: 10px 12px 0; }
    .lesson-content { padding: 14px 14px 16px; }
    .illustration { min-height: 120px; }
    .illustration-art { font-size: 50px; }
    .screen-footer { padding: 12px; }
    .footer-side { gap: 6px; }
    .btn { padding: 10px 12px; }
    .card-title { font-size: 22px; }
    .card-text { font-size: 16px; }
    .guide-panel { padding: 12px; }
    .unit-table th, .unit-table td { padding: 9px 8px; font-size: 13px; }
    .next-steps { padding: 14px; }
    .lesson-actions .btn { flex: 1 1 100%; }
    .modal { padding: 18px; }
}
@media (max-width: 380px) {
    .top-header .brand-subtitle { display: none; }
    .top-header .brand-name { font-size: 15px; }
    .top-header .header-actions { right: 6px; }
    .top-header .header-button, .top-header .header-profile-avatar { width: 30px; height: 30px; }
    .top-header .brand { right: 76px; }
    .index-main-content { padding-left: 10px; padding-right: 10px; }
    .intro-banner { flex-direction: column; }
    .voice-buttons { grid-template-columns: 1fr 1fr; }
    .voice-btn.primary { grid-column: 1 / -1; }
    .btn, .lesson-actions .btn { max-width: 100%; white-space: normal; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; }
}

/* ---------- Helpers ---------- */
[hidden] { display: none !important; }
#lessonHeading { scroll-margin-top: calc(var(--header-h) + 12px); }


/* =========================================================
   GLAME SHARED TOPBAR — MATCHED TO activities.php
   Header-only overrides; page content and PHP behavior retained.
========================================================= */
:root { --header-h: 70px; --menu-size: 42px; }

header.top-header {
    position: fixed !important;
    top: 0 !important; left: 0 !important; right: 0 !important;
    width: 100% !important;
    height: var(--header-h) !important;
    min-height: var(--header-h) !important;
    box-sizing: border-box !important;
    padding: 10px 24px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: rgba(255,255,255,.96) !important;
    color: var(--glame-ink, #172b43) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--glame-border, #dbe5ec) !important;
    border-radius: 0 !important;
    box-shadow: 0 4px 18px rgba(23,40,63,.045) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    backdrop-filter: blur(12px) !important;
    z-index: 1200 !important;
}
header.top-header .brand {
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%,-50%) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    min-width: 0 !important;
    max-width: calc(100% - 190px) !important;
    margin: 0 !important;
    text-align: center !important;
    text-decoration: none !important;
}
header.top-header .brand-logo {
    width: 44px !important; height: 44px !important;
    min-width: 44px !important; flex: 0 0 44px !important;
    padding: 5px !important;
    display: flex !important; align-items: center !important; justify-content: center !important;
    box-sizing: border-box !important;
    background: #eef5f8 !important;
    border: 1px solid #d7e3ea !important;
    border-radius: 15px !important;
}
header.top-header .brand-logo img {
    display: block !important; width: 100% !important; height: 100% !important;
    object-fit: contain !important;
}
header.top-header .brand-text {
    min-width: 0 !important;
    text-align: center !important;
}
header.top-header .brand-name {
    margin: 0 !important;
    font-size: 22px !important;
    line-height: 1.2 !important;
    font-weight: 850 !important;
    letter-spacing: 1.5px !important;
    color: transparent !important;
    background: linear-gradient(90deg,#1685d1,#218d87,#7b55cf) !important;
    -webkit-background-clip: text !important;
    background-clip: text !important;
    -webkit-text-fill-color: transparent !important;
}
header.top-header .brand-subtitle {
    display: block !important;
    margin-top: 2px !important;
    font-size: 10px !important;
    line-height: 1.4 !important;
    font-weight: 700 !important;
    letter-spacing: .7px !important;
    color: var(--glame-muted, #718096) !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
header.top-header .header-actions {
    position: absolute !important;
    top: 50% !important; right: 24px !important;
    transform: translateY(-50%) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 9px !important;
    margin: 0 !important;
}
header.top-header .header-button {
    width: 39px !important; height: 39px !important;
    min-width: 39px !important; min-height: 39px !important;
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important; justify-content: center !important;
    overflow: hidden !important; padding: 0 !important;
    border: 1px solid #dbe5ec !important;
    border-radius: 13px !important;
    background: #f0f5f8 !important;
    color: #172b43 !important;
    font-size: 19px !important;
    line-height: 1 !important;
    text-decoration: none !important;
}
header.top-header .header-button:hover {
    background: #e5f4f1 !important;
    border-color: #c7e6e0 !important;
}
header.top-header .header-profile-avatar,
header.top-header .header-avatar,
header.top-header .avatar {
    width: 42px !important; height: 42px !important;
    min-width: 42px !important; min-height: 42px !important;
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important; justify-content: center !important;
    overflow: hidden !important;
    border: 2px solid #d9e8eb !important;
    border-radius: 50% !important;
    background: linear-gradient(135deg,#218d87,#6bc7b6) !important;
    color: #fff !important;
    font-size: 16px !important;
    font-weight: 800 !important;
    text-decoration: none !important;
}
header.top-header .header-profile-avatar img,
header.top-header .header-avatar img,
header.top-header .avatar img {
    display: block !important; width: 100% !important; height: 100% !important;
    object-fit: cover !important;
}
/* Activities uses a separate, fixed hamburger. Preserve each page's own
   button ID and click handler while matching its size and placement. */
.index-menu-button, .menu-button, button.topbar-menu-button {
    position: fixed !important;
    top: 14px !important; left: 16px !important;
    width: 42px !important; height: 42px !important;
    min-width: 42px !important; min-height: 42px !important;
    padding: 0 !important;
    display: flex !important;
    align-items: center !important; justify-content: center !important;
    box-sizing: border-box !important;
    border: 1px solid rgba(23,43,67,.18) !important;
    border-radius: 12px !important;
    background: linear-gradient(135deg,#d5eaf5 0%,#63c5b5 100%) !important;
    color: #172b43 !important;
    font-size: 23px !important;
    font-weight: 800 !important;
    line-height: 1 !important;
    box-shadow: 0 4px 12px rgba(23,43,67,.18) !important;
    z-index: 1210 !important;
}
header.top-header .header-date { display: none !important; }

@media (max-width: 650px) {
    :root { --header-h: 66px; --menu-size: 38px; }
    header.top-header {
        height: 66px !important; min-height: 66px !important;
        padding: 8px 10px 8px 60px !important;
    }
    header.top-header .brand {
        left: 60px !important; right: auto !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        justify-content: flex-start !important;
        gap: 7px !important;
        max-width: calc(100% - 160px) !important;
    }
    header.top-header .brand-logo {
        width: 37px !important; height: 37px !important;
        min-width: 37px !important; flex-basis: 37px !important;
        padding: 4px !important; border-radius: 12px !important;
    }
    header.top-header .brand-name { font-size: 17px !important; }
    header.top-header .brand-subtitle {
        font-size: 8px !important; letter-spacing: .35px !important;
        max-width: 190px !important;
    }
    header.top-header .header-actions {
        right: 9px !important; gap: 5px !important;
    }
    header.top-header .header-button {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        border-radius: 10px !important; font-size: 15px !important;
    }
    header.top-header .header-profile-avatar,
    header.top-header .header-avatar,
    header.top-header .avatar {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        font-size: 14px !important;
    }
    .index-menu-button, .menu-button, button.topbar-menu-button {
        top: 12px !important; left: 10px !important;
        width: 38px !important; height: 38px !important;
        min-width: 38px !important; min-height: 38px !important;
        font-size: 22px !important;
    }
}
@media (max-width: 380px) {
    header.top-header .brand-subtitle { display: none !important; }
    header.top-header .brand-name { font-size: 15px !important; }
    header.top-header .header-actions { right: 6px !important; }
    header.top-header .header-button,
    header.top-header .header-profile-avatar,
    header.top-header .header-avatar,
    header.top-header .avatar {
        width: 30px !important; height: 30px !important;
        min-width: 30px !important; min-height: 30px !important;
    }
}
    
    
.logout-confirm-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(18, 42, 55, 0.58);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.logout-confirm-overlay.show {
    display: flex;
}

.logout-confirm-box {
    width: 100%;
    max-width: 390px;
    padding: 32px 28px;
    background: #ffffff;
    border: 1px solid #dcece6;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 18px 55px rgba(23, 63, 80, 0.16);
    animation: logoutPopupIn 0.22s ease;
}

.logout-confirm-icon {
    width: 62px;
    height: 62px;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e5f5ef;
    color: #174b68;
    font-size: 27px;
}

.logout-confirm-box h3 {
    margin: 0 0 10px;
    color: #173f59;
    font-size: 21px;
    font-weight: 700;
}

.logout-confirm-box p {
    margin: 0;
    color: #718982;
    font-size: 14px;
    line-height: 1.7;
}

.logout-confirm-buttons {
    display: flex;
    gap: 12px;
    margin-top: 26px;
}

.logout-confirm-buttons button {
    flex: 1;
    height: 44px;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.logout-cancel-btn {
    background: #eaf5f1;
    color: #37665d;
}

.logout-cancel-btn:hover {
    background: #dceee7;
}

.logout-yes-btn {
    background: linear-gradient(135deg, #173f63 0%, #174b68 55%, #69b99e 100%);
    color: #ffffff;
}

.logout-yes-btn:hover {
    background: linear-gradient(135deg, #10334f 0%, #174b68 55%, #55a88d 100%);
    box-shadow: 0 4px 12px rgba(23, 75, 104, 0.22);
}

@keyframes logoutPopupIn {
    from {
        opacity: 0;
        transform: translateY(12px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 420px) {
    .logout-confirm-box {
        padding: 27px 20px;
    }

    .logout-confirm-buttons {
        gap: 9px;
    }
}


</style>

<link rel="stylesheet" href="assets/css/glame-student-layout.css?v=4">
</head>

    <div class="logout-confirm-overlay" id="logoutConfirm">
    <div class="logout-confirm-box">

        <div class="logout-confirm-icon">🚪</div>

        <h3>Confirm Logout</h3>

        <p>Are you sure you want to log out of your GLAME account?</p>

        <div class="logout-confirm-buttons">
            <button type="button"
                    class="logout-cancel-btn"
                    onclick="closeLogoutConfirmation()">
                Cancel
            </button>

            <button type="button"
                    class="logout-yes-btn"
                    id="confirmLogoutBtn">
                Log Out
            </button>
        </div>

    </div>
</div>
<body>

<!-- =========================================================
     HEADER
========================================================= -->
<header class="top-header">
    <div class="header-left">
        <button class="menu-button" id="menuButton" type="button" aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false">☰</button>

        
        <a href="index.php?page=home" class="brand" aria-label="GLAME home">
            <div class="brand-logo"><img src="./G-logo.png" alt="GLAME logo"></div>
            <div class="brand-text">
                <div class="brand-name">GLAME</div>
                <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
            </div>
        </a>
    </div>
    <div class="header-actions">
        <a href="index.php?page=settings" class="header-button" title="Settings" aria-label="Settings">⚙️</a>
        <a href="profile.php" class="avatar header-avatar header-profile-avatar" title="View profile" aria-label="Open your profile">
            <?php if (!empty($userProfilePic)): ?>
                <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
            <?php else: ?>
                <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </a>
    </div>
</header>

<!-- =========================================================
     SIDEBAR
========================================================= -->
<aside class="index-sidebar" id="sidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link " href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link active" href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link " href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
    <a class="sidebar-link " href="investigate.php"><span class="sidebar-link-icon">🔎</span><span>Explore</span></a>

    <div class="sidebar-title">ACCOUNT</div>
    <a class="sidebar-link " href="progress.php"><span class="sidebar-link-icon">📊</span><span>My Progress</span></a>
    <a class="sidebar-link " href="index.php?page=settings"><span class="sidebar-link-icon">⚙️</span><span>Settings</span></a>
<a href="logout.php" class="sidebar-logout"
   onclick="return showLogoutConfirmation(event, this);">
    <span aria-hidden="true">↪</span>
    <span>Logout</span>
</a>

    <div class="sidebar-profile">
        <a href="profile.php" class="sidebar-profile-link" aria-label="View your profile">
            <div class="sidebar-profile-user">
                <div class="sidebar-avatar">
                    <?php if (!empty($userProfilePic)): ?>
                        <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
                    <?php else: ?>
                        <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <strong><?= htmlspecialchars((string)($userName ?? 'Student'), ENT_QUOTES, 'UTF-8') ?></strong>
                    <span>Student account · View profile</span>
                </div>
            </div>
        </a>
    </div>
</aside>
<!-- =========================================================
     OVERLAY
========================================================= -->
<div class="index-sidebar-overlay" id="sidebarOverlay"></div>

<!-- =========================================================
     MAIN CONTENT
========================================================= -->
<main class="index-main-content" id="main">

    <div class="index-content-container">



        <?php if ($dbWarning): ?>
            <div class="flash error" role="alert"><?= h($dbWarning) ?></div>
        <?php endif; ?>

        <?php if ($flash): ?>
            <div class="flash <?= $flashType === "success" ? "success" : "error" ?>" role="<?= $flashType === "success" ? "status" : "alert" ?>">
                <?= h($flash) ?>
            </div>
        <?php endif; ?>

        <section class="intro-banner">
            <div class="intro-main">
                <div class="eyebrow">Your scientific learning adventure</div>
                <h2>Let's Learn, Young Scientist!</h2>
                <p>Explore each lesson card, tap the examples, test your understanding with the Quick Check, then continue to the next GLAME step.</p>
                <div class="overall-progress" aria-label="Lesson progress">
                    <div class="overall-label">
                        <span><?= (int)$completedCount ?> of 8 lessons completed</span>
                        <span><?= (int)$progressPercent ?>%</span>
                    </div>
                    <div class="overall-bar"><span style="width:<?= (int)$progressPercent ?>%"></span></div>
                </div>
            </div>
            <div class="coin-box">
                <div class="coin-number">🪙 <?= (int)$_SESSION["glame_coins"] ?></div>
                <div class="coin-caption">LEARNING COINS</div>
            </div>
        </section>

        <nav class="tracker" aria-label="GLAME learning sequence">
            <a class="tracker-item"><span class="tracker-icon">🎮</span>Games</a>
            <div class="tracker-item active" aria-current="step"><span class="tracker-icon">📚</span>Lessons</div>
            <a class="tracker-item" ><span class="tracker-icon">📝</span>Activities</a>
            <a class="tracker-item" ><span class="tracker-icon">📏</span>Measure</a>
            <a class="tracker-item"><span class="tracker-icon">🔬</span>Experiment</a>
        </nav>

        <?php if (!empty($teacherPublishedLessons)): ?>
        <section class="teacher-section" aria-labelledby="teacherLessonsHeading">
            <h2 id="teacherLessonsHeading">📚 Lessons from Your Teacher</h2>
            <p>These extra lessons are shared by your assigned teacher.</p>
            <div class="teacher-grid">
                <?php foreach ($teacherPublishedLessons as $teacherLesson): ?>
                <article class="teacher-card">
                    <h3><?= h($teacherLesson["title"]) ?></h3>
                    <?php if (!empty($teacherLesson["description"])): ?><p><?= h($teacherLesson["description"]) ?></p><?php endif; ?>
                    <div class="pill-row">
                        <?php if (!empty($teacherLesson["category"])): ?><span class="pill"><?= h($teacherLesson["category"]) ?></span><?php endif; ?>
                        <?php if (!empty($teacherLesson["difficulty"])): ?><span class="pill"><?= h($teacherLesson["difficulty"]) ?></span><?php endif; ?>
                        <span class="pill <?= !empty($teacherLesson["completed"]) ? "ok" : "" ?>"><?= !empty($teacherLesson["completed"]) ? "✓ Completed" : "Not completed" ?></span>
                    </div>
                    <a class="btn primary" href="teacher_lesson.php?id=<?= (int)$teacherLesson["id"] ?>">Open Lesson →</a>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <nav class="lesson-switcher" id="lessonSwitcher" aria-label="Choose a lesson">
            <?php foreach ($lessons as $number => $lesson): ?>
                <?php
                    $id = $lessonIds[$number] ?? 0;
                    $done = $id > 0 && isset($completed[$id]);
                ?>
                <a class="lesson-chip <?= $number === $week ? "active" : "" ?> <?= $done ? "done" : "" ?>"
                   href="lessons.php?week=<?= $number ?>"
                   title="<?= h($lesson["title"]) ?>"
                   <?= $number === $week ? 'aria-current="page"' : "" ?>>
                    <?= $done ? "✓ " : "" ?>Lesson <?= $number ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <section class="lesson-screen" aria-labelledby="lessonHeading">

            <div class="lesson-head">
                <div>
                    <div class="screen-meta">Lesson <?= $week ?> of 8</div>
                    <h2 id="lessonHeading"><?= h($current["title"]) ?></h2>
                    <p class="lesson-sub"><?= h($current["subtitle"]) ?></p>
                </div>
                <span class="status-pill <?= $isCompleted ? "done" : "" ?>">
                    <?= $isCompleted ? "✓ Quick Check passed" : "Quick Check not yet passed" ?>
                </span>
            </div>

            <div class="screen-toolbar">
                <div class="toolbar-controls">
                    <select class="small-control" id="languageSelect" aria-label="Interface language">
                        <option value="en">English</option>
                        <option value="fil">Filipino (labels only)</option>
                        <option value="ceb">Cebuano (labels only)</option>
                    </select>
                    <button class="small-control" type="button" id="textSmaller" aria-label="Smaller text">A−</button>
                    <button class="small-control" type="button" id="textLarger" aria-label="Larger text">A+</button>
                    <button class="small-control" type="button" id="glossaryOpen" data-i18n="glossary">📖 Glossary</button>
                </div>
            </div>

            <div class="language-notice" id="languageNotice" role="status" hidden></div>

            <div class="lesson-progress" role="progressbar" aria-label="Card progress" aria-valuemin="0" aria-valuemax="<?= count($current["cards"]) ?>" aria-valuenow="1" id="cardProgressBar">
                <span id="cardProgress" style="width:<?= (int)(100 / max(1, count($current["cards"]))) ?>%"></span>
            </div>

            <div class="card-nav" id="cardNav" aria-label="Lesson cards"></div>

            <noscript><div class="noscript-note">JavaScript is required to show the lesson cards. Please enable JavaScript and reload this page.</div></noscript>
            <div class="js-error" id="jsError" hidden>The lesson cards could not be displayed. Please reload the page.</div>

            <div class="lesson-content" id="lessonContent">
                <div class="card-area" id="cardArea">
                    <div class="card-counter" id="cardCounter"></div>
                    <h3 class="card-title" id="cardTitle"></h3>

                    <div class="illustration">
                        <div class="illustration-art" id="cardArt" aria-hidden="true">📚</div>
                        <div class="illustration-caption" id="illustrationCaption"></div>
                    </div>

                    <div class="card-text" id="cardText"></div>
                    <div class="interactive-area" id="interactiveArea"></div>
                    <div class="card-tip" id="cardTip"></div>
                </div>

                <aside class="guide-panel" aria-label="Lesson guide">
                    <div class="guide-avatar" aria-hidden="true">🧑‍🔬</div>
                    <div class="guide-name">Mika the Young Scientist</div>
                    <div class="speech-bubble" id="guideSpeech"><?= h($current["guide"]) ?></div>

                    <div class="voice-box" id="voiceBox">
                        <div class="voice-title" data-i18n="voiceTitle">🔊 Read this card aloud</div>
                        <div class="voice-buttons">
                            <button class="voice-btn primary" type="button" id="voicePlay"><span id="voicePlayIcon" aria-hidden="true">▶</span><span id="voicePlayLabel">Play</span></button>
                            <button class="voice-btn" type="button" id="voicePause" disabled><span aria-hidden="true">⏸</span><span data-i18n="pause">Pause</span></button>
                            <button class="voice-btn" type="button" id="voiceStop" disabled><span aria-hidden="true">■</span><span data-i18n="stop">Stop</span></button>
                        </div>
                        <div class="voice-status" id="voiceStatus" role="status" aria-live="polite"></div>
                        <div class="voice-progress" id="voiceProgressWrap" aria-hidden="true"><span id="voiceProgress"></span></div>
                    </div>

                    <div class="lock-note <?= $isCompleted ? "done" : "" ?>">
                        <?php if ($isCompleted): ?>
                            ✅ This lesson's Quick Check has been passed and your progress is saved.
                        <?php else: ?>
                            Review the lesson cards, then complete the Quick Check to record your lesson progress.
                        <?php endif; ?>
                    </div>
                </aside>
            </div>

            <div class="screen-footer">
                <div class="footer-side">
                    <button class="btn" id="backButton" type="button" data-i18n="back">← Back</button>
                </div>
                <div class="footer-side">
                    <button class="btn" id="replayButton" type="button" data-i18n="replay">↻ Replay</button>
                    <button class="btn primary" id="nextButton" type="button">Next →</button>
                </div>
            </div>
        </section>

        <section class="next-steps <?= $isCompleted ? "complete" : "" ?>" aria-labelledby="nextStepsHeading">
            <?php if ($isCompleted): ?>
                <h3 id="nextStepsHeading">🎉 Lesson <?= $week ?> complete!</h3>
                <p>Your Quick Check is saved. Continue with the GLAME learning sequence: Activities → Measure → Experiment.</p>
            <?php else: ?>
                <h3 id="nextStepsHeading">Ready to check what you learned?</h3>
                <p>Go through all the lesson cards, then take the Quick Check. You need at least two correct answers to pass.</p>
            <?php endif; ?>
            <div class="lesson-actions">
                <button class="btn primary" type="button" id="quickCheckOpen">📝 <?= $isCompleted ? "Review Quick Check" : "Start Quick Check" ?></button>
                <a class="btn" href="index.php?page=activities">📝 Continue to ACTIVITIES →</a>
                <a class="btn" href="index.php?page=measure&amp;week=<?= $week ?>">📏 Continue to MEASURE →</a>
                <?php if ($week > 1): ?>
                    <a class="btn" href="lessons.php?week=<?= $week - 1 ?>">← Previous lesson</a>
                <?php endif; ?>
                <?php if ($week < 8): ?>
                    <a class="btn" href="lessons.php?week=<?= $week + 1 ?>">Next lesson →</a>
                <?php else: ?>
                    <a class="btn" href="index.php?page=progress">View progress →</a>
                <?php endif; ?>
            </div>
        </section>

        <p class="bottom-note">
            GLAME — Games, Lessons, Activities, Measure, Explore.<br>
            Required session flow: Games → Lessons → Activities → Measure → Experiment.
        </p>
    </div>
</main>

<!-- QUICK CHECK -->
<div class="modal-backdrop" id="quizModal" role="dialog" aria-modal="true" aria-labelledby="quizTitle">
    <div class="modal">
        <h2 id="quizTitle">Quick Check</h2>
        <p class="modal-sub">Answer the questions to check your understanding. You need at least two correct answers to pass this Quick Check. If you do not pass, review the lesson cards and try again.</p>

        <form method="POST" action="lessons.php?week=<?= $week ?>">
            <input type="hidden" name="week" value="<?= $week ?>">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

            <?php foreach ($current["quiz"] as $index => $question): ?>
                <fieldset class="quiz-question">
                    <legend><?= $index + 1 ?>. <?= h($question["q"]) ?></legend>

                    <?php foreach ($question["options"] as $optionIndex => $option): ?>
                        <label class="quiz-option">
                            <input type="radio" name="answers[<?= $index ?>]" value="<?= $optionIndex ?>" required>
                            <span><?= h($option) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <div class="modal-actions">
                <button class="btn" type="button" id="quizCancel">Cancel</button>
                <button class="btn primary" type="submit" name="submit_quick_check" value="1">Submit answers</button>
            </div>
        </form>
    </div>
</div>

<!-- GLOSSARY -->
<div class="modal-backdrop" id="glossaryModal" role="dialog" aria-modal="true" aria-labelledby="glossaryTitle">
    <div class="modal glossary-modal">
        <h2 id="glossaryTitle">Lesson Glossary</h2>
        <p class="modal-sub">Important words for this card.</p>
        <div id="glossaryContent"></div>
        <div class="modal-actions">
            <button class="btn primary" type="button" id="glossaryClose">Close</button>
        </div>
    </div>
</div>

<script>
const lessonData = <?= json_encode($current, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const currentWeek = <?= (int)$week ?>;

/* SPEECH-MODULE-START */
/*
 * GlameSpeech — one shared read-aloud engine built on window.speechSynthesis.
 *
 * - Only one speech session can exist. Every play/resume/stop bumps `session`;
 *   callbacks from older utterances check it and are ignored.
 * - Text is split into sentence-sized chunks. This avoids the ~15 s cut-off in
 *   Chrome and lets Pause/Resume work the same way in every browser: Pause
 *   cancels the current sentence and Resume restarts that sentence.
 *   (Native speechSynthesis.pause() is not supported on Android Chrome.)
 * - Voices load late in many browsers, so voices are read on `voiceschanged`
 *   and play() waits briefly if the list is still empty.
 * - A watchdog reports "no sound started" instead of leaving the button dead.
 */
const GlameSpeech = (function (win) {
    "use strict";

    const native = win && win.GlameAndroid && typeof win.GlameAndroid.speak === "function" ? win.GlameAndroid : null;
    const synth = win && win.speechSynthesis ? win.speechSynthesis : null;
    const supported = !!native || !!(synth && typeof win.SpeechSynthesisUtterance === "function");

    const MAX_CHUNK = 170;        // characters per utterance
    const VOICE_WAIT = 1500;      // ms to wait for the voice list to load
    const START_TIMEOUT = 6000;   // ms before we report "no sound started"
    const CANCEL_GAP = 90;        // ms between cancel() and the next speak()
    const LANG_PREFIX = { en: ["en", "eng"], fil: ["fil", "tl"], ceb: ["ceb"] };
    const LANG_TAG = { en: "en-US", fil: "fil-PH", ceb: "ceb-PH" };

    let voices = [];
    let state = "idle";           // idle | starting | playing | paused
    let chunks = [];
    let index = 0;
    let session = 0;
    let lang = "en";
    let current = null;           // keep a reference so the utterance is not garbage-collected
    let watchdog = null;
    let delayTimer = null;
    let listener = function () {};
    let voicesListener = function () {};

    function emit(type, extra) {
        const payload = { type: type, state: state, index: index, total: chunks.length };
        if (extra) { for (const k in extra) payload[k] = extra[k]; }
        try { listener(payload); } catch (e) { /* UI errors must not break speech */ }
    }

    function clearTimers() {
        if (watchdog) { clearTimeout(watchdog); watchdog = null; }
        if (delayTimer) { clearTimeout(delayTimer); delayTimer = null; }
    }

    function refreshVoices() {
        try { voices = synth.getVoices() || []; } catch (e) { voices = []; }
        try { voicesListener(voices); } catch (e) { /* ignore */ }
    }

    function normLang(l) { return String(l || "").toLowerCase().replace(/_/g, "-"); }

    function pickVoice(code) {
        if (!voices.length) return null;
        const prefixes = LANG_PREFIX[code] || [code];
        const matches = voices.filter(function (v) {
            const l = normLang(v.lang);
            return prefixes.some(function (p) { return l === p || l.indexOf(p + "-") === 0; });
        });
        if (!matches.length) return null;
        const rank = function (v) {
            const l = normLang(v.lang);
            let s = 0;
            if (code === "en") { s += l === "en-us" ? 4 : (l === "en-gb" || l === "en-ph") ? 3 : 1; }
            if (v.localService) s += 1;
            if (v.default) s += 1;
            return s;
        };
        return matches.slice().sort(function (a, b) { return rank(b) - rank(a); })[0];
    }

    /* ---------- Text preparation ---------- */

    function packWords(text, max) {
        const out = [];
        let line = "";
        text.split(" ").forEach(function (word) {
            if (!word) return;
            if ((line ? line + " " : "").length + word.length > max && line) { out.push(line); line = word; }
            else { line = line ? line + " " + word : word; }
        });
        if (line) out.push(line);
        return out;
    }

    function splitLong(sentence) {
        const parts = sentence.replace(/([,;:])\s+/g, "$1\u0001").split("\u0001");
        const out = [];
        let buf = "";
        parts.forEach(function (p) {
            p = p.trim();
            if (!p) return;
            if (p.length > MAX_CHUNK) {
                if (buf) { out.push(buf); buf = ""; }
                packWords(p, MAX_CHUNK).forEach(function (w) { out.push(w); });
            } else if (buf && (buf + " " + p).length > MAX_CHUNK) {
                out.push(buf); buf = p;
            } else {
                buf = buf ? buf + " " + p : p;
            }
        });
        if (buf) out.push(buf);
        return out;
    }

    function toChunks(text) {
        const clean = String(text == null ? "" : text).replace(/\s+/g, " ").trim();
        if (!clean || !/[A-Za-z0-9]/.test(clean)) return [];
        // Split only where punctuation is followed by a space, so "2.5 m" stays whole.
        const sentences = clean.replace(/([.!?])\s+/g, "$1\u0001").split("\u0001");
        const out = [];
        let buf = "";
        sentences.forEach(function (s) {
            s = s.trim();
            if (!s) return;
            if (s.length > MAX_CHUNK) {
                if (buf) { out.push(buf); buf = ""; }
                splitLong(s).forEach(function (p) { out.push(p); });
                return;
            }
            if (buf && buf.length < 40 && (buf + " " + s).length <= MAX_CHUNK) { buf = buf + " " + s; }
            else { if (buf) out.push(buf); buf = s; }
        });
        if (buf) out.push(buf);
        return out;
    }

    /* ---------- Internal control ---------- */

    function hardStop() {
        session++;
        clearTimers();
        current = null;
        if (native) { try { native.stop(); } catch (e) { /* ignore */ } }
        else if (synth) { try { synth.cancel(); } catch (e) { /* ignore */ } }
    }

    function finish() {
        session++;
        clearTimers();
        current = null;
        chunks = [];
        index = 0;
        state = "idle";
        emit("finished");
    }

    function fail(code) {
        hardStop();
        state = "idle";
        emit("error", { code: code || "unknown" });
        chunks = [];
        index = 0;
    }

    function waitForVoices(my, cb) {
        refreshVoices();
        if (voices.length) { cb(); return; }
        let waited = 0;
        (function poll() {
            if (my !== session) return;
            refreshVoices();
            if (voices.length || waited >= VOICE_WAIT) { cb(); return; }
            waited += 150;
            delayTimer = setTimeout(poll, 150);
        })();
    }

    // Speak right away when the engine is idle (keeps the user-gesture on iOS);
    // otherwise leave a short gap after cancel().
    function startSoon(my, fn) {
        let busy = false;
        try { busy = !!(synth.speaking || synth.pending); } catch (e) { busy = false; }
        if (!busy) { fn(); return; }
        delayTimer = setTimeout(function () { if (my === session) fn(); }, CANCEL_GAP);
    }

    function speakChunk(my) {
        if (my !== session) return;
        if (index >= chunks.length) { finish(); return; }

        const u = new win.SpeechSynthesisUtterance(chunks[index]);
        const voice = pickVoice(lang);
        if (voice) { u.voice = voice; u.lang = voice.lang; }
        else { u.lang = LANG_TAG[lang] || "en-US"; }
        u.rate = 0.92;
        u.pitch = 1;
        u.volume = 1;

        u.onstart = function () {
            if (my !== session) return;
            if (watchdog) { clearTimeout(watchdog); watchdog = null; }
            const first = state !== "playing";
            state = "playing";
            if (first) emit("playing", { voiceName: voice ? voice.name : "", noVoice: !voice && voices.length > 0 });
            emit("progress");
        };
        u.onend = function () {
            if (my !== session) return;
            index++;
            speakChunk(my);
        };
        u.onerror = function (ev) {
            if (my !== session) return;
            const code = ev && ev.error ? ev.error : "unknown";
            if (code === "canceled" || code === "interrupted") return;
            fail(code);
        };

        current = u;
        if (watchdog) clearTimeout(watchdog);
        watchdog = setTimeout(function () {
            if (my !== session || state !== "starting") return;
            let active = false;
            try { active = !!synth.speaking; } catch (e) { active = false; }
            if (active) { state = "playing"; emit("playing", {}); return; }
            fail("no-start");
        }, START_TIMEOUT);

        try { synth.speak(u); } catch (e) { fail("exception"); }
    }

    /* ---------- Native Android callbacks ---------- */
    if (native) {
        win.GlameNativeSpeech = {
            _onStart: function () {
                if (state !== "playing") { state = "playing"; emit("playing", { voiceName: "Android Text-to-Speech", native: true }); }
                emit("progress");
            },
            _onChunkDone: function () { index++; emit("progress"); },
            _onDone: function () { finish(); },
            _onPaused: function () { state = "paused"; emit("paused"); },
            _onStopped: function () {},
            _onError: function (code) { fail(code || "native-speech-error"); }
        };
    }

    /* ---------- Public API ---------- */

    function play(text, langCode) {
        if (!supported) { emit("unsupported"); return false; }
        const parts = toChunks(text);
        if (!parts.length) { emit("empty"); return false; }

        hardStop();                       // never two sessions at once
        lang = LANG_PREFIX[langCode] ? langCode : "en";
        chunks = parts;
        index = 0;
        const my = ++session;
        state = "starting";
        emit("starting");
        if (native) {
            try { native.speak(chunks.join(" "), lang); }
            catch (e) { fail("native-exception"); return false; }
            return true;
        }
        waitForVoices(my, function () {
            if (my !== session) return;
            startSoon(my, function () { speakChunk(my); });
        });
        return true;
    }

    function pause() {
        if (state !== "playing") return false;
        if (native) { try { native.pause(); state = "paused"; emit("paused"); return true; } catch (e) { return false; } }
        // Cancel the current sentence; resume() starts it again from its beginning.
        session++;
        clearTimers();
        current = null;
        try { synth.cancel(); } catch (e) { /* ignore */ }
        state = "paused";
        emit("paused");
        return true;
    }

    function resume() {
        if (state !== "paused") return false;
        if (!supported) return false;
        if (native) { try { native.resume(); state = "starting"; emit("starting"); return true; } catch (e) { return false; } }
        const my = ++session;
        state = "starting";
        emit("starting");
        startSoon(my, function () { speakChunk(my); });
        return true;
    }

    function stop(silent) {
        const wasActive = state !== "idle";
        hardStop();
        chunks = [];
        index = 0;
        state = "idle";
        if (silent) emit("reset");
        else if (wasActive) emit("stopped");
    }

    function init() {
        if (!supported || native) return;
        refreshVoices();
        if (typeof synth.addEventListener === "function") synth.addEventListener("voiceschanged", refreshVoices);
        else if ("onvoiceschanged" in synth) synth.onvoiceschanged = refreshVoices;
    }

    init();

    return {
        isSupported: function () { return supported; },
        getState: function () { return state; },
        voiceNameFor: function (code) { if (native) return "Android Text-to-Speech"; const v = pickVoice(code); return v ? v.name : ""; },
        voiceCount: function () { return native ? 1 : voices.length; },
        onChange: function (fn) { listener = typeof fn === "function" ? fn : function () {}; },
        onVoices: function (fn) { voicesListener = typeof fn === "function" ? fn : function () {}; },
        play: play,
        pause: pause,
        resume: resume,
        stop: stop,
        _toChunks: toChunks   // exposed for testing
    };
})(typeof window !== "undefined" ? window : null);
/* SPEECH-MODULE-END */

(function () {
"use strict";

const $ = id => document.getElementById(id);
const cards = (lessonData && Array.isArray(lessonData.cards)) ? lessonData.cards : [];

let cardIndex = 0;
let textSize = 16;
let language = "en";
const seenCards = new Set([0]);

/* =========================================================
   Interface text (labels only — lesson content stays English)
========================================================= */
const I18N = {
    en: {
        glossary: "📖 Glossary", voiceTitle: "🔊 Read this card aloud",
        play: "Play", resume: "Resume", pause: "Pause", stop: "Stop",
        back: "← Back", replay: "↻ Replay", next: "Next →", quickCheck: "Quick Check →",
        card: "CARD {n} OF {t}", tipLabel: "💡 Mika's tip:",
        ready: "Ready. Press Play to listen to this card.",
        preparing: "Getting the voice ready…",
        reading: "Reading… part {n} of {t}",
        paused: "Paused. Press Resume to continue.",
        finished: "Finished reading this card.",
        stopped: "Stopped.",
        noText: "There is no text to read on this card.",
        unsupported: "Read aloud is not supported by this browser. Try an up-to-date Chrome, Edge, or Safari.",
        noSound: "No sound started. Check your volume and silent mode, or install a text-to-speech voice on your device.",
        blocked: "The browser blocked the audio. Tap Play again.",
        voiceFail: "The voice could not read this card ({code}). Try Play again.",
        noEnglishVoice: "No English voice was found, so your device's default voice is being used.",
        noGlossary: "No extra glossary terms are listed for this card.",
        hearDef: "🔊 Hear definition"
    },
    fil: {
        glossary: "📖 Talasalitaan", voiceTitle: "🔊 Pakinggan ang card na ito",
        play: "I-play", resume: "Ituloy", pause: "I-pause", stop: "Itigil",
        back: "← Bumalik", replay: "↻ Ulitin", next: "Susunod →", quickCheck: "Mabilis na Pagsusuri →",
        card: "CARD {n} SA {t}", tipLabel: "💡 Tip ni Mika:",
        ready: "Handa na. Pindutin ang I-play para pakinggan ang card na ito.",
        preparing: "Inihahanda ang boses…",
        reading: "Binabasa… bahagi {n} sa {t}",
        paused: "Naka-pause. Pindutin ang Ituloy para magpatuloy.",
        finished: "Tapos nang basahin ang card na ito.",
        stopped: "Itinigil.",
        noText: "Walang tekstong mababasa sa card na ito.",
        unsupported: "Hindi sinusuportahan ng browser na ito ang pagbasa nang malakas. Subukan ang updated na Chrome, Edge, o Safari.",
        noSound: "Walang tunog na nagsimula. Tingnan ang volume at silent mode, o mag-install ng text-to-speech na boses sa device.",
        blocked: "Hinarang ng browser ang audio. Pindutin muli ang I-play.",
        voiceFail: "Hindi nabasa ng boses ang card na ito ({code}). Subukang i-play muli.",
        noEnglishVoice: "Walang nakitang English na boses, kaya ginagamit ang default na boses ng device.",
        noGlossary: "Walang karagdagang termino sa talasalitaan para sa card na ito.",
        hearDef: "🔊 Pakinggan ang kahulugan"
    },
    ceb: {
        glossary: "📖 Glosaryo", voiceTitle: "🔊 Paminawa kini nga card",
        play: "I-play", resume: "Ipadayon", pause: "I-pause", stop: "Undanga",
        back: "← Balik", replay: "↻ Balika", next: "Sunod →", quickCheck: "Dali nga Pagsusi →",
        card: "CARD {n} SA {t}", tipLabel: "💡 Tip ni Mika:",
        ready: "Andam na. Pindota ang I-play aron paminawon kini nga card.",
        preparing: "Gihanda ang tingog…",
        reading: "Gibasa… bahin {n} sa {t}",
        paused: "Naka-pause. Pindota ang Ipadayon aron magpadayon.",
        finished: "Human na ang pagbasa niini nga card.",
        stopped: "Gipahunong.",
        noText: "Walay teksto nga mabasa niini nga card.",
        unsupported: "Dili suportado sa kini nga browser ang pagbasa nga makadungog. Sulayi ang updated nga Chrome, Edge, o Safari.",
        noSound: "Walay tingog nga nagsugod. Susiha ang volume ug silent mode, o mag-install og text-to-speech nga tingog sa device.",
        blocked: "Gibabagan sa browser ang audio. Pindota pag-usab ang I-play.",
        voiceFail: "Wala mabasa sa tingog kini nga card ({code}). Sulayi pag-usab ang I-play.",
        noEnglishVoice: "Walay nakitang English nga tingog, busa gigamit ang default nga tingog sa device.",
        noGlossary: "Walay dugang nga termino sa glosaryo alang niini nga card.",
        hearDef: "🔊 Paminawa ang kahulogan"
    }
};

function t(key, vars) {
    const table = I18N[language] || I18N.en;
    let text = Object.prototype.hasOwnProperty.call(table, key) ? table[key] : (I18N.en[key] || key);
    if (vars) Object.keys(vars).forEach(k => { text = text.replace("{" + k + "}", vars[k]); });
    return text;
}

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, ch => ({
        "&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#039;"
    })[ch]);
}

/* =========================================================
   Sidebar (same behavior as before)
========================================================= */
function setSidebarState(shouldOpen) {
    const sidebar = $("sidebar");
    const overlay = $("sidebarOverlay");
    const button = $("menuButton");
    if (!sidebar || !overlay) return;

    sidebar.classList.toggle("open", shouldOpen);
    overlay.classList.toggle("show", shouldOpen);

    if (button) {
        button.setAttribute("aria-expanded", shouldOpen ? "true" : "false");
        button.setAttribute("aria-label", shouldOpen ? "Close navigation menu" : "Open navigation menu");
        button.textContent = shouldOpen ? "×" : "☰";
    }
    document.body.style.overflow = shouldOpen && window.innerWidth <= 900 ? "hidden" : "";
}
function toggleSidebar() { setSidebarState(!$("sidebar").classList.contains("open")); }
function closeSidebar() { setSidebarState(false); }

$("menuButton").addEventListener("click", toggleSidebar);
$("sidebarOverlay").addEventListener("click", closeSidebar);
document.querySelectorAll("#sidebar a").forEach(link => link.addEventListener("click", closeSidebar));
window.addEventListener("resize", () => { if (window.innerWidth > 900) closeSidebar(); });

/* =========================================================
   Card rendering
========================================================= */
function renderNav() {
    const nav = $("cardNav");
    nav.innerHTML = "";
    cards.forEach((card, i) => {
        const b = document.createElement("button");
        b.type = "button";
        b.textContent = String(i + 1);
        b.className = (i === cardIndex ? "active" : (seenCards.has(i) ? "seen" : ""));
        b.setAttribute("aria-label", "Card " + (i + 1) + ": " + card.title);
        if (i === cardIndex) b.setAttribute("aria-current", "step");
        b.addEventListener("click", () => goToCard(i));
        nav.appendChild(b);
    });
    const active = nav.querySelector(".active");
    if (active) nav.scrollLeft = active.offsetLeft - nav.clientWidth / 2 + active.clientWidth / 2;
}

function renderCard() {
    const card = cards[cardIndex];
    const total = cards.length;

    $("cardCounter").textContent = t("card", { n: cardIndex + 1, t: total });
    $("cardTitle").textContent = card.title;
    $("cardArt").textContent = card.art || "📚";
    $("cardText").textContent = card.text || "";
    $("cardTip").innerHTML = card.tip ? "<strong>" + escapeHTML(t("tipLabel")) + "</strong> " + escapeHTML(card.tip) : "";
    $("illustrationCaption").textContent = lessonData.subtitle || "";
    $("guideSpeech").textContent = card.tip || lessonData.guide || "";
    $("cardProgress").style.width = ((cardIndex + 1) / total * 100) + "%";
    $("cardProgressBar").setAttribute("aria-valuenow", String(cardIndex + 1));
    $("backButton").disabled = cardIndex === 0;
    $("nextButton").textContent = cardIndex === total - 1 ? t("quickCheck") : t("next");

    renderNav();
    renderInteractive(card);
}

function goToCard(index, keepScroll) {
    if (index < 0 || index >= cards.length) return;
    GlameSpeech.stop(true);            // a new card never keeps speaking the old one
    cardIndex = index;
    seenCards.add(index);
    renderCard();
    if (!keepScroll) {
        const heading = $("lessonHeading");
        if (heading && heading.getBoundingClientRect().top < 0) heading.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}
function previousCard() { if (cardIndex > 0) goToCard(cardIndex - 1); }
function nextCard() {
    if (cardIndex < cards.length - 1) goToCard(cardIndex + 1);
    else openQuickCheck();
}

function renderInteractive(card) {
    const area = $("interactiveArea");
    area.innerHTML = "";

    if (Array.isArray(card.examples) && card.examples.length) {
        const grid = document.createElement("div");
        grid.className = "example-grid";
        const detail = document.createElement("div");
        detail.className = "example-detail";
        detail.setAttribute("aria-live", "polite");

        card.examples.forEach(example => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "example-button";
            button.innerHTML = '<span class="example-symbol" aria-hidden="true">' + escapeHTML(example.symbol || "🔎") + '</span>' +
                               '<span class="example-name">' + escapeHTML(example.name) + '</span>';
            button.addEventListener("click", () => {
                grid.querySelectorAll(".example-button").forEach(item => item.classList.remove("selected"));
                button.classList.add("selected");
                detail.classList.add("show");
                detail.innerHTML = "<strong>" + escapeHTML(example.name) + "</strong><br>" + escapeHTML(example.detail);
                $("guideSpeech").textContent = example.detail;
            });
            grid.appendChild(button);
        });

        area.appendChild(grid);
        area.appendChild(detail);
    }

    if (card.ruler) {
        const wrapper = document.createElement("div");
        wrapper.innerHTML =
            '<div class="ruler-wrap"><div class="ruler" id="interactiveRuler">' +
            Array.from({ length: 31 }, (_, i) =>
                '<div class="ruler-tick ' + (i % 10 === 0 ? "major" : "") + '" data-mark="' + i + '" title="' +
                (i === 0 ? "Zero mark" : i % 10 === 0 ? "Centimeter mark" : "Millimeter division") + '">' +
                (i % 10 === 0 ? "<span>" + (i / 10) + "</span>" : "") + "</div>").join("") +
            '</div></div>' +
            '<div class="zoom-row"><label for="rulerZoom">Zoom</label>' +
            '<input type="range" min="1" max="4" step=".5" value="1" id="rulerZoom"><strong id="zoomValue">1×</strong></div>' +
            '<div class="example-detail show" id="rulerLabel">Tap a mark on the ruler.</div>';
        area.appendChild(wrapper);

        $("interactiveRuler").addEventListener("click", event => {
            const tick = event.target.closest(".ruler-tick");
            if (tick) rulerMark(Number(tick.getAttribute("data-mark")));
        });
        // Widen the ruler (instead of scaling it) so the wrapper can scroll to every mark.
        $("rulerZoom").addEventListener("input", function () {
            const w = Math.round(440 * Number(this.value));
            const ruler = $("interactiveRuler");
            ruler.style.width = w + "px";
            ruler.style.minWidth = w + "px";
            $("zoomValue").textContent = this.value + "×";
        });
    }

    if (Array.isArray(card.steps) && card.steps.length) {
        const list = document.createElement("div");
        list.className = "steps-list";
        list.innerHTML = card.steps.map((step, index) =>
            '<div class="step-row"><span class="step-number">' + (index + 1) + '</span><span>' + escapeHTML(step) + '</span></div>'
        ).join("");
        area.appendChild(list);
    }

    if (card.formula) {
        const formula = document.createElement("div");
        formula.className = "formula-box";
        formula.textContent = card.formula;
        area.appendChild(formula);
    }

    if (card.table) {
        const wrap = document.createElement("div");
        wrap.className = "table-wrap";
        wrap.innerHTML =
            '<table class="unit-table">' +
            '<caption>Example: Mass of a sample object in three trials</caption>' +
            '<thead><tr><th>Trial</th><th>Mass (g)</th><th>Observation</th></tr></thead>' +
            '<tbody>' +
            '<tr><td>1</td><td>15.1</td><td>First recorded reading</td></tr>' +
            '<tr><td>2</td><td>14.9</td><td>Second recorded reading</td></tr>' +
            '<tr><td>3</td><td>15.0</td><td>Third recorded reading</td></tr>' +
            '<tr><td>Mean</td><td>15.0</td><td>Calculated summary</td></tr>' +
            '</tbody></table>';
        area.appendChild(wrap);
        const note = document.createElement("p");
        note.className = "table-note";
        note.textContent = "Sample values for practice. In your own investigation, record the real readings you measure.";
        area.appendChild(note);
    }
}

function rulerMark(mark) {
    let message;
    if (mark === 0) message = "Zero mark: line up the beginning of the object here when possible.";
    else if (mark % 10 === 0) message = "Centimeter mark: " + (mark / 10) + " cm.";
    else message = "Millimeter division: " + mark + " mm from zero on this scale.";
    $("rulerLabel").textContent = message;
    $("guideSpeech").textContent = message;
}

function replayCard() {
    GlameSpeech.stop(true);
    renderCard();
}

function changeTextSize(direction) {
    textSize = Math.max(12, Math.min(25, textSize + direction * 2));
    $("cardText").style.fontSize = textSize + "px";
    $("cardTip").style.fontSize = Math.max(12, textSize - 2) + "px";
}

/* =========================================================
   Read aloud — text preparation
========================================================= */
const UNITS = [
    ["cm³", "cubic centimeter"], ["m³", "cubic meter"], ["km", "kilometer"], ["cm", "centimeter"],
    ["mm", "millimeter"], ["kg", "kilogram"], ["mg", "milligram"], ["mL", "milliliter"],
    ["g", "gram"], ["L", "liter"], ["m", "meter"], ["s", "second"], ["K", "kelvin"]
];
const UNIT_MAP = {};
UNITS.forEach(u => { UNIT_MAP[u[0]] = u[1]; });

function speechClean(text) {
    return String(text == null ? "" : text)
        .replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/gu, "")
        .replace(/(\d[\d,]*(?:\.\d+)?)\s*(cm³|m³|km|cm|mm|kg|mg|mL|g|L|m|s|K)(?![A-Za-z³])/g, (all, num, unit) =>
            num + " " + UNIT_MAP[unit] + (num === "1" ? "" : "s"))
        .replace(/\s?°C/g, " degrees Celsius")
        .replace(/\s?°F/g, " degrees Fahrenheit")
        .replace(/°/g, " degrees")
        .replace(/×/g, " times ")
        .replace(/÷/g, " divided by ")
        .replace(/−/g, " minus ")
        .replace(/→/g, " to ")
        .replace(/=/g, " equals ")
        .replace(/_{2,}/g, " blank ")
        .replace(/\s[—]\s/g, ", ")
        .replace(/[–—]/g, " ")
        .replace(/\s+/g, " ")
        .trim();
}

function endSentence(s) {
    s = String(s || "").trim();
    if (!s) return "";
    return /[.!?]$/.test(s) ? s : s + ".";
}

function cardToSpeech(card) {
    const parts = [card.title, card.text];
    if (Array.isArray(card.steps) && card.steps.length) {
        parts.push("Steps. " + card.steps.map((s, i) => "Step " + (i + 1) + ". " + endSentence(s)).join(" "));
    }
    if (card.formula) parts.push("Formula. " + String(card.formula).split("\n").map(endSentence).join(" "));
    if (Array.isArray(card.examples) && card.examples.length) {
        parts.push("Examples. " + card.examples.map(e => endSentence(e.name) + " " + endSentence(e.detail)).join(" "));
    }
    if (card.tip) parts.push("Tip. " + card.tip);
    return speechClean(parts.map(endSentence).filter(Boolean).join(" "));
}

/* =========================================================
   Read aloud — controls and status
========================================================= */
const playBtn = $("voicePlay"), pauseBtn = $("voicePause"), stopBtn = $("voiceStop");
let statusState = { key: "ready", vars: null, cls: "" };
let lastProgress = { n: 0, t: 0 };

function setStatus(key, vars, cls) {
    statusState = { key: key, vars: vars || null, cls: cls || "" };
    renderStatus();
}
function renderStatus() {
    const el = $("voiceStatus");
    el.textContent = t(statusState.key, statusState.vars);
    el.className = "voice-status" + (statusState.cls ? " " + statusState.cls : "");
}
function setVoiceProgress(show, fraction) {
    $("voiceProgressWrap").classList.toggle("active", !!show);
    $("voiceProgress").style.width = Math.max(0, Math.min(100, (fraction || 0) * 100)) + "%";
}
function renderVoiceButtons(state) {
    const supported = GlameSpeech.isSupported();
    playBtn.disabled = !supported || !(state === "idle" || state === "paused");
    pauseBtn.disabled = !supported || state !== "playing";
    stopBtn.disabled = !supported || state === "idle";
    $("voicePlayLabel").textContent = state === "paused" ? t("resume") : t("play");
}

function errorKey(code) {
    if (code === "no-start") return "noSound";
    if (code === "not-allowed") return "blocked";
    return "voiceFail";
}

GlameSpeech.onChange(ev => {
    renderVoiceButtons(ev.state);
    switch (ev.type) {
        case "starting":
            setStatus("preparing");
            break;
        case "playing":
            lastProgress = { n: ev.index + 1, t: ev.total };
            setStatus(ev.noVoice ? "noEnglishVoice" : "reading", lastProgress, ev.noVoice ? "error" : "ok");
            setVoiceProgress(true, (ev.index + 1) / Math.max(1, ev.total));
            break;
        case "progress":
            lastProgress = { n: ev.index + 1, t: ev.total };
            if (statusState.key === "reading") setStatus("reading", lastProgress, "ok");
            setVoiceProgress(true, (ev.index + 1) / Math.max(1, ev.total));
            break;
        case "paused":
            setStatus("paused");
            break;
        case "finished":
            setStatus("finished", null, "ok");
            setVoiceProgress(false, 0);
            break;
        case "stopped":
            setStatus("stopped");
            setVoiceProgress(false, 0);
            break;
        case "reset":
            setStatus("ready");
            setVoiceProgress(false, 0);
            break;
        case "empty":
            setStatus("noText", null, "error");
            break;
        case "unsupported":
            setStatus("unsupported", null, "error");
            break;
        case "error":
            setStatus(errorKey(ev.code), { code: ev.code }, "error");
            setVoiceProgress(false, 0);
            break;
    }
});

playBtn.addEventListener("click", () => {
    const st = GlameSpeech.getState();
    if (st === "paused") { GlameSpeech.resume(); return; }
    if (st !== "idle") return;               // ignore taps while already starting/playing
    if (!cards.length) return;
    GlameSpeech.play(cardToSpeech(cards[cardIndex]), "en");   // lesson text is English
});
pauseBtn.addEventListener("click", () => { GlameSpeech.pause(); });
stopBtn.addEventListener("click", () => { GlameSpeech.stop(false); setStatus("stopped"); setVoiceProgress(false, 0); });

if (!GlameSpeech.isSupported()) {
    renderVoiceButtons("idle");
    setStatus("unsupported", null, "error");
} else {
    renderVoiceButtons("idle");
    setStatus("ready");
}

// Never keep talking after the student leaves the page.
window.addEventListener("pagehide", () => GlameSpeech.stop(true));
window.addEventListener("beforeunload", () => GlameSpeech.stop(true));

/* =========================================================
   Language (interface labels only)
========================================================= */
function applyLanguage(code) {
    language = I18N[code] ? code : "en";
    document.querySelectorAll("[data-i18n]").forEach(el => { el.textContent = t(el.getAttribute("data-i18n")); });
    if (cards.length) renderCard();
    renderVoiceButtons(GlameSpeech.getState());
    renderStatus();
    renderLanguageNotice();
    if ($("glossaryModal").classList.contains("open")) renderGlossary();
}

function renderLanguageNotice() {
    const box = $("languageNotice");
    box.innerHTML = "";
    if (language === "en") { box.hidden = true; return; }

    const name = language === "fil" ? "Filipino" : "Cebuano";
    const native = language === "fil"
        ? "Mga label at button lang ng lesson viewer ang naisalin sa Filipino. Ang mga lesson card, talasalitaan, at Quick Check ay nananatiling English."
        : "Ang mga label ug button lang sa lesson viewer ang gihubad ngadto sa Cebuano. Ang mga lesson card, glosaryo, ug Quick Check nagpabiling English.";
    const english = "Only the lesson viewer's buttons and labels are translated, and these translations should be checked by a teacher or fluent speaker. Lesson cards, glossary, and Quick Check are still in English.";

    let voiceLine;
    if (!GlameSpeech.isSupported()) {
        voiceLine = "Read aloud is not available in this browser.";
    } else {
        const v = GlameSpeech.voiceNameFor(language);
        voiceLine = v
            ? "A " + name + " voice is installed on this device (" + v + "), but the lesson text is English, so Read aloud uses an English voice."
            : "No " + name + " voice was found on this device. The lesson text is English, so Read aloud uses an English voice.";
    }

    [native, english, voiceLine].forEach(text => {
        const p = document.createElement("p");
        p.textContent = text;
        box.appendChild(p);
    });
    box.hidden = false;
}

$("languageSelect").addEventListener("change", function () {
    applyLanguage(this.value);
    try { localStorage.setItem("glame_lessons_language", language); } catch (e) { /* storage may be unavailable */ }
});
GlameSpeech.onVoices(() => { if (language !== "en") renderLanguageNotice(); });

/* =========================================================
   Modals
========================================================= */
let lastFocus = null;

function openModal(id) {
    const modal = $(id);
    lastFocus = document.activeElement;
    modal.classList.add("open");
    const focusable = modal.querySelector("input, button, select, textarea, a[href]");
    if (focusable) focusable.focus({ preventScroll: true });
}
function closeModal(id) {
    $(id).classList.remove("open");
    if (lastFocus && typeof lastFocus.focus === "function") lastFocus.focus({ preventScroll: true });
    lastFocus = null;
}
function anyModalOpen() {
    return $("quizModal").classList.contains("open") || $("glossaryModal").classList.contains("open");
}

function openQuickCheck() { GlameSpeech.stop(true); openModal("quizModal"); }
function closeQuickCheck() { closeModal("quizModal"); }

function renderGlossary() {
    const glossary = (cards[cardIndex] && cards[cardIndex].glossary) || {};
    const container = $("glossaryContent");
    const entries = Object.entries(glossary);
    container.innerHTML = "";

    if (!entries.length) {
        const p = document.createElement("p");
        p.className = "modal-sub";
        p.style.marginTop = "12px";
        p.textContent = t("noGlossary");
        container.appendChild(p);
        return;
    }

    entries.forEach(([word, definition]) => {
        const item = document.createElement("div");
        item.className = "glossary-item";
        const strong = document.createElement("strong");
        strong.textContent = word;
        const p = document.createElement("p");
        p.textContent = definition;
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "small-control";
        btn.textContent = t("hearDef");
        btn.addEventListener("click", () => {
            GlameSpeech.play(speechClean(endSentence(word) + " " + endSentence(definition)), "en");
        });
        item.appendChild(strong);
        item.appendChild(p);
        item.appendChild(btn);
        container.appendChild(item);
    });
}
function openGlossary() { renderGlossary(); openModal("glossaryModal"); }
function closeGlossary() { GlameSpeech.stop(true); closeModal("glossaryModal"); }

/* =========================================================
   Wiring (each control has exactly one listener)
========================================================= */
$("backButton").addEventListener("click", previousCard);
$("nextButton").addEventListener("click", nextCard);
$("replayButton").addEventListener("click", replayCard);
$("textSmaller").addEventListener("click", () => changeTextSize(-1));
$("textLarger").addEventListener("click", () => changeTextSize(1));
$("glossaryOpen").addEventListener("click", openGlossary);
$("glossaryClose").addEventListener("click", closeGlossary);
$("quickCheckOpen").addEventListener("click", openQuickCheck);
$("quizCancel").addEventListener("click", closeQuickCheck);
$("quizModal").addEventListener("click", e => { if (e.target === $("quizModal")) closeQuickCheck(); });
$("glossaryModal").addEventListener("click", e => { if (e.target === $("glossaryModal")) closeGlossary(); });

document.addEventListener("keydown", event => {
    if (event.key === "Escape") {
        closeSidebar();
        if ($("quizModal").classList.contains("open")) closeQuickCheck();
        if ($("glossaryModal").classList.contains("open")) closeGlossary();
        return;
    }

    // Keep Tab inside an open dialog.
    if (event.key === "Tab" && anyModalOpen()) {
        const modal = $("quizModal").classList.contains("open") ? $("quizModal") : $("glossaryModal");
        const items = Array.from(modal.querySelectorAll("input, button, select, textarea, a[href]")).filter(el => !el.disabled);
        if (items.length) {
            const first = items[0], last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
        return;
    }

    // Arrow keys change cards only when no control or dialog needs them.
    if (anyModalOpen() || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const tag = (event.target && event.target.tagName ? event.target.tagName : "").toLowerCase();
    if (tag === "input" || tag === "select" || tag === "textarea") return;
    if (event.key === "ArrowLeft") previousCard();
    if (event.key === "ArrowRight") nextCard();
});

let touchStartX = 0, touchStartY = 0, touchIgnore = false;
$("cardArea").addEventListener("touchstart", event => {
    const t0 = event.changedTouches[0];
    touchStartX = t0.screenX;
    touchStartY = t0.screenY;
    // Do not treat scrolling the ruler or a table as a card swipe.
    touchIgnore = !!(event.target.closest && event.target.closest(".ruler-wrap, .table-wrap, input"));
}, { passive: true });
$("cardArea").addEventListener("touchend", event => {
    if (touchIgnore) return;
    const t1 = event.changedTouches[0];
    const dx = t1.screenX - touchStartX;
    const dy = t1.screenY - touchStartY;
    if (Math.abs(dx) > 75 && Math.abs(dx) > Math.abs(dy) * 1.5) {
        if (dx < 0) nextCard(); else previousCard();
    }
}, { passive: true });

/* =========================================================
   Start
========================================================= */
(function centerActiveLessonChip() {
    const sw = $("lessonSwitcher");
    const active = sw && sw.querySelector(".lesson-chip.active");
    if (active) sw.scrollLeft = active.offsetLeft - sw.clientWidth / 2 + active.clientWidth / 2;
})();

if (!cards.length) {
    $("jsError").hidden = false;
    $("lessonContent").hidden = true;
} else {
    let saved = "en";
    try { saved = localStorage.getItem("glame_lessons_language") || "en"; } catch (e) { saved = "en"; }
    if (!I18N[saved]) saved = "en";
    $("languageSelect").value = saved;
    applyLanguage(saved);          // also renders the first card
}
})();
</script>

    <script>
let logoutDestination = 'logout.php';

function showLogoutConfirmation(event, link) {
    event.preventDefault();

    logoutDestination = link.href;

    document.getElementById('logoutConfirm')
        .classList.add('show');

    return false;
}

function closeLogoutConfirmation() {
    document.getElementById('logoutConfirm')
        .classList.remove('show');
}

document.getElementById('confirmLogoutBtn')
    .addEventListener('click', function () {
        window.location.href = logoutDestination;
    });

document.getElementById('logoutConfirm')
    .addEventListener('click', function (event) {
        if (event.target === this) {
            closeLogoutConfirmation();
        }
    });

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeLogoutConfirmation();
    }
});
</script>

<script src="glame-voice.js?v=1.3" defer></script>
</body>
</html>