<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';

$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = $_SESSION["user_role"] ?? "student";

$userId = (int) ($_SESSION["user_id"] ?? 0);
$investigation = $_GET["investigation"] ?? "";
$step = isset($_GET["step"]) ? (int) $_GET["step"] : 1;

if ($step < 1) {
    $step = 1;
}

if ($step > 5) {
    $step = 5;
}

$investigationSessions = [
    "session1" => ["week"=>1,"title"=>"The Case of the Different Rulers","icon"=>"📏","problem"=>"Why did Ana, Ben, and Carlo get different measurements for the same notebook?","overview"=>"Compare measurements made with a paper clip, a pencil, and a ruler. Learn why standard units help everyone understand the same result.","panuto"=>"Basahin ang kuwento at tingnan ang talaan. Sagutin ang apat na tanong. Gamitin ang datos upang ipaliwanag kung bakit mahalaga ang pamantayang yunit.","materials"=>"Notebook, paper clip, pencil, ruler, and Science Journal.","method"=>["Read the story and study the results table.","Name the quantity that was measured.","Compare the three units and decide which result everyone can understand.","Answer the questions and write a conclusion."],"method_tl"=>["Basahin ang kuwento at tingnan ang talaan ng mga resulta.","Tukuyin kung anong sukat ang kinuha.","Ihambing ang mga yunit at piliin ang sukat na madaling maunawaan ng lahat.","Sagutin ang mga tanong at isulat ang konklusyon."],"table"=>[["Person","Tool or unit","Result"],["Ana","Paper clips","9 paper clips"],["Ben","Pencils","2 pencils"],["Carlo","Ruler","22.5 cm"]],"questions"=>["What quantity was measured?","Why are the three answers different?","Which measurement can everyone in the class understand?","What should the group do next time?"],"conclusion"=>"We should use ______ units because ______."],
    "session2" => ["week"=>2,"title"=>"Thumb–Index Finger Span vs. Ruler","icon"=>"📐","problem"=>"Will measuring the same book using a thumb–index finger span and a ruler give the same measurement?","overview"=>"Measure the same side of a book first using the distance between your thumb and index finger, then using an actual ruler. Record both results and compare the measurements.","panuto"=>"Sukatin ang parehong gilid ng libro gamit muna ang pagitan ng hinlalaki at hintuturo, pagkatapos ay gumamit ng totoong ruler. Itala at ihambing ang dalawang resulta.","materials"=>"One book, actual ruler, calculator, and Digital Science Journal.","method"=>["Choose one book and use the same side for both measurements.","Place your thumb and index finger apart and use the distance between their tips as a measuring unit.","Move your fingers along the same side of the book and count the spans needed to cover its length.","Align the ruler's zero mark with one end of the same side and read the length in centimeters.","Record both measurements, answer the questions, and write your conclusion."],"method_tl"=>["Pumili ng isang libro at gamitin ang parehong gilid sa dalawang paraan ng pagsukat.","Ihiwalay ang hinlalaki at hintuturo at gamitin ang pagitan ng mga dulo bilang panukat.","Ilipat ang mga daliri sa parehong gilid ng libro at bilangin kung ilang span ang kailangan.","Itapat ang zero mark ng ruler sa isang dulo at basahin ang haba sa sentimetro.","Itala ang dalawang sukat, sagutin ang mga tanong, at isulat ang konklusyon."],"table"=>[["Measurement Method","Recorded Result"],["Thumb–Index Finger Span",""],["Ruler",""]],"questions"=>["Which measurement method did you use first?","Did you get the same measurement using your thumb–index finger span and a ruler? Why or why not?","Which method gives a more consistent and accurate measurement? Explain your answer."],"conclusion"=>"The ruler gives a more ______ measurement because ______."],
    "session3" => ["week"=>3,"title"=>"Bigger Means Heavier?","icon"=>"⚖️","problem"=>"Does a larger object always have a larger mass?","overview"=>"Measure the mass of a cotton ball, marble, sponge, and wooden block. Compare object size with mass. Use a balance and record grams (g).","panuto"=>"Sukatin ang masa ng bulak, holen, espongha, at kahoy gamit ang timbangan. Itala ang masa sa gramo (g) at ihambing ito sa laki ng bawat bagay.","materials"=>"Cotton ball, marble, sponge, wooden block, balance, and Science Journal.","method"=>["Look at the four objects and describe each size as small, medium, or large.","Use a balance to measure the mass of each object in grams.","Record each object, its size, and its mass.","Arrange the objects from the smallest mass to the largest mass.","Answer the questions and write a conclusion."],"method_tl"=>["Tingnan ang apat na bagay at tukuyin kung maliit, katamtaman, o malaki ang bawat isa.","Gamitin ang timbangan upang sukatin ang masa ng bawat bagay sa gramo.","Itala ang bagay, laki, at masa nito.","Ayusin ang mga bagay mula sa pinakamagaan hanggang sa pinakamabigat.","Sagutin ang mga tanong at isulat ang konklusyon."],"table"=>[["Object","Size","Mass (g)"],["Cotton ball","",""],["Marble","",""],["Sponge","",""],["Wooden block","",""]],"questions"=>["Which object is the biggest?","Which object has the greatest mass?","What can you say about object size and mass?"],"conclusion"=>"Size ______ always tell the mass because ______."],
    "session4" => ["week"=>4,"title"=>"Which Stone Takes Up More Space?","icon"=>"🧪","problem"=>"Which of the three stones has the greatest volume?","overview"=>"Use water displacement to find the volume of three stones. Record the starting water level and the final water level. The difference is the stone's volume.","panuto"=>"Gamitin ang water displacement upang masukat ang bolyum ng tatlong bato. Itala ang unang antas at huling antas ng tubig. Ibawas ang unang bolyum sa huling bolyum.","materials"=>"Three stones (A, B, and C), graduated cylinder, water, and Science Journal.","method"=>["Pour water into the graduated cylinder and record the initial volume in mL.","Carefully place Stone A in the water and record the final volume.","Subtract initial volume from final volume to get the stone's volume.","Repeat for Stones B and C.","Arrange the stones from greatest to least volume and write a conclusion."],"method_tl"=>["Lagyan ng tubig ang graduated cylinder at itala ang unang bolyum sa mL.","Maingat na ilagay ang Bato A sa tubig at itala ang huling bolyum.","Ibawas ang unang bolyum sa huling bolyum upang makuha ang bolyum ng bato.","Ulitin ang pagsukat para sa Bato B at Bato C.","Ayusin ang mga bato mula sa pinakamalaki hanggang sa pinakamaliit na bolyum at sumulat ng konklusyon."],"table"=>[["Stone","Initial volume (mL)","Final volume (mL)","Stone volume (mL)"],["A","","",""],["B","","",""],["C","","",""]],"questions"=>["Which stone has the greatest volume?","Why do we subtract the initial volume from the final volume?","How could you make the measurement more accurate?"],"conclusion"=>"Stone ______ has the greatest volume because ______."],
    "session5" => ["week"=>5,"title"=>"How Fast Does Hot Water Cool?","icon"=>"🌡️","problem"=>"How does the temperature of hot water change as time passes?","overview"=>"Read the thermometer when the simulation pauses at 0, 2, 4, 6, 8, and 10 minutes. Record each temperature in degrees Celsius (°C). Simulated readings must be treated as practice data.","panuto"=>"Basahin ang termometro sa bawat paghinto ng simulation sa 0, 2, 4, 6, 8, at 10 minuto. Itala ang temperatura sa degree Celsius (°C). Ang simulated na datos ay para sa pagsasanay.","materials"=>"Beaker of hot water, thermometer or virtual thermometer, timer, and Science Journal.","method"=>["Start the cooling-water simulation.","At each pause, wait for the thermometer reading to become steady.","Read the temperature at eye level and record it with °C.","Make a line graph with time (min) on the x-axis and temperature (°C) on the y-axis.","Answer the questions and write a conclusion."],"method_tl"=>["Simulan ang simulation ng paglamig ng tubig.","Sa bawat paghinto, hintaying maging hindi gumagalaw ang reading ng termometro.","Basahin ang temperatura sa kapantay ng mata at itala ito kasama ang °C.","Gumawa ng line graph: oras (min) sa x-axis at temperatura (°C) sa y-axis.","Sagutin ang mga tanong at isulat ang konklusyon."],"table"=>[["Time (min)","Temperature (°C)"],["0",""],["2",""],["4",""],["6",""],["8",""],["10",""]],"questions"=>["What happened to the temperature as time passed?","During which time interval did the water cool fastest?","What do you predict the temperature will be at 12 minutes? Explain your estimate."],"conclusion"=>"As time passed, the water temperature ______. The data show ______."],
    "session6" => ["week"=>6,"title"=>"Whose Measurement Can We Trust?","icon"=>"🎯","problem"=>"How close are your repeated measurements of the same pencil to its teacher-verified accepted length?","overview"=>"Measure the same pencil three times using an actual ruler. Calculate the mean and range, then compare your mean with the accepted length provided by your teacher.","panuto"=>"Sukatin ang parehong lapis nang tatlong beses gamit ang totoong ruler. Kunin ang mean at range, pagkatapos ay ihambing ang mean sa tinatanggap na haba na ibinigay ng guro.","materials"=>"One pencil with a teacher-verified accepted length, actual ruler, calculator, and Digital Science Journal.","method"=>["Obtain the assigned pencil and an actual ruler.","Check that the ruler starts at zero.","Place the pencil along the ruler and read the length at eye level.","Record the measurement, reposition the ruler, and repeat two more times.","Calculate the mean and range of the three trials.","Compare the mean with the teacher-verified accepted length and write your conclusion."],"method_tl"=>["Kunin ang itinalagang lapis at totoong ruler.","Tiyaking nagsisimula sa zero ang ruler.","Ilagay ang lapis sa tabi ng ruler at basahin ang sukat habang kapantay ng mata.","Itala ang sukat, muling iposisyon ang ruler, at ulitin nang dalawang beses.","Kalkulahin ang mean at range ng tatlong pagsukat.","Ihambing ang mean sa tinatanggap na haba na ibinigay ng guro at isulat ang konklusyon."],"table"=>[["Trial","Measured Length (cm)"],["Trial 1",""],["Trial 2",""],["Trial 3",""]],"questions"=>["Were your three measurements exactly the same?","Is your mean close to the accepted length?","What could have caused differences in your measurements?","How can you improve your next measurement?"],"conclusion"=>"My measurements were ______ because ______. I can reduce measurement errors by ______."],
    "session7" => ["week"=>7,"title"=>"Measuring and Comparing Plant Heights","icon"=>"🌱","problem"=>"Which of five actual seedlings or small plants has the greatest height?","overview"=>"Measure five actual plants using a ruler. Record their heights in centimeters, organize the results in a data table, and create a bar graph to compare them.","panuto"=>"Sukatin ang taas ng limang totoong punla o maliliit na halaman gamit ang ruler. Itala ang mga sukat sa sentimetro, ayusin ang mga ito sa talahanayan, at gumawa ng bar graph.","materials"=>"Five actual seedlings or small plants, ruler, calculator, and Digital Science Journal.","method"=>["Obtain five prepared seedlings or small plants.","Place each plant on a flat surface.","Position the ruler vertically beside the plant.","Measure each plant from the base of the stem to its highest point.","Record each actual height in centimeters.","Repeat a reading if needed to check its accuracy.","Arrange the five measurements in a data table and create a bar graph comparing plant heights."],"method_tl"=>["Kumuha ng limang inihandang punla o maliliit na halaman.","Ilagay ang bawat halaman sa patag na ibabaw.","Iposisyon nang patayo ang ruler sa tabi ng halaman.","Sukatin mula sa base ng tangkay hanggang sa pinakamataas na bahagi nito.","Itala ang aktuwal na taas sa sentimetro.","Ulitin ang pagbasa kung kinakailangan upang tiyakin ang katumpakan.","Ayusin ang limang sukat sa talahanayan at gumawa ng bar graph upang paghambingin ang taas."],"table"=>[["Plant","Height (cm)"],["Plant A",""],["Plant B",""],["Plant C",""],["Plant D",""],["Plant E",""]],"questions"=>["Which plant has the greatest height?","Which plant has the shortest height?","Why is a data table useful when comparing measurements?","What information can you understand more easily from the bar graph?","How did you make sure that your measurements were recorded correctly?"],"conclusion"=>"The data show that Plant ______ has the greatest height at ______ cm. The table and bar graph help me compare the plants because ______."],
    "session8" => ["week"=>8,"title"=>"My Investigation Report","icon"=>"🔬","problem"=>"Does the length of a pendulum affect the time it takes to complete 10 swings?","overview"=>"Use your Session 8 Measure results to complete a full science report. Compare string lengths with the mean time for 10 swings. Keep the mass and release angle the same.","panuto"=>"Gamitin ang mga resulta sa Measure ng Session 8 upang kumpletuhin ang ulat. Ihambing ang haba ng tali sa mean time ng 10 indayog. Panatilihing pareho ang masa at anggulo ng pagbitaw.","materials"=>"Pendulum, string, ruler, stopwatch, data table, calculator, and Science Journal.","method"=>["Set the string length to 20, 40, 60, 80, and 100 cm.","Time 10 swings for each length and repeat three trials.","Record every trial in seconds (s) and calculate the mean time.","Make a line graph of string length (cm) against mean time (s).", "Use your data to answer the analysis questions and write a Claim–Evidence–Reasoning conclusion."],"method_tl"=>["Itakda ang haba ng tali sa 20, 40, 60, 80, at 100 cm.","Orasan ang 10 indayog at ulitin ito nang tatlong beses sa bawat haba.","Itala ang bawat pagsubok sa segundo (s) at kunin ang mean time.","Gumawa ng line graph ng haba ng tali (cm) at mean time (s).","Gamitin ang datos upang sagutin ang mga tanong at gumawa ng konklusyong Pahayag–Ebidensya–Katwiran."],"table"=>[["String length (cm)","Trial 1 (s)","Trial 2 (s)","Trial 3 (s)","Mean time (s)"],["20","","","",""],["40","","","",""],["60","","","",""],["80","","","",""],["100","","","",""]],"questions"=>["What happens to the time as the string gets longer?","Was your hypothesis supported by the results? Explain.","What errors could have affected the measurements?","How could you improve this investigation?"],"conclusion"=>"The data show that ______ (claim). For example, ______ (evidence). This happens because ______ (reasoning)."]
];
$isDetail = isset($investigationSessions[$investigation]);

/* Save hands-on Experiment readings into the shared measurement history.
   These records can then be reused by Session 7's Data Table Builder. */
function glameSaveExperimentMeasurements(mysqli $db, int $userId, int $sessionNumber, array $answers): int
{
    if ($userId <= 0 || $sessionNumber < 2 || $sessionNumber > 7) return 0;
    $entries = array();
    $simulated = (stripos((string)($answers["data_note"] ?? ""), "simulated") !== false) ? 1 : 0;
    $add = function($tool, $object, $rawValue, $unit, $trial = 1) use (&$entries) {
        $rawValue = trim((string)$rawValue);
        if ($rawValue === "") return;
        if (is_numeric($rawValue)) {
            $value = (float)$rawValue;
        } elseif (preg_match('/-?\\d+(?:\\.\\d+)?/', $rawValue, $match)) {
            $value = (float)$match[0];
        } else {
            return;
        }
        $entries[] = array(
            "tool" => substr((string)$tool, 0, 120),
            "object" => substr((string)$object, 0, 180),
            "value" => $value,
            "unit" => substr((string)$unit, 0, 20),
            "trial" => max(1, (int)$trial)
        );
    };

    if ($sessionNumber === 2) {
        $add("Experiment: Thumb–Index Span", "Book measured with thumb–index finger span", $answers["data_1_1"] ?? "", "spans");
        $add("Experiment: Actual Ruler", "Same book measured with ruler", $answers["data_2_1"] ?? "", "cm");
    } elseif ($sessionNumber === 3) {
        $objects = array("Cotton ball", "Marble", "Sponge", "Wooden block");
        foreach ($objects as $index => $object) {
            $row = $index + 1;
            $add("Experiment: Digital Scale", $object, $answers["data_" . $row . "_2"] ?? "", "g", 1);
        }
    } elseif ($sessionNumber === 4) {
        foreach (array("A", "B", "C") as $index => $stone) {
            $row = $index + 1;
            $add("Experiment: Graduated Cylinder", "Stone " . $stone, $answers["data_" . $row . "_3"] ?? "", "mL", 1);
        }
    } elseif ($sessionNumber === 5) {
        $times = array(0, 2, 4, 6, 8, 10);
        foreach ($times as $index => $minute) {
            $row = $index + 1;
            $add("Experiment: Stopwatch", "Cooling water at " . $minute . " min", $minute, "min", 1);
            $add("Experiment: Thermometer", "Cooling water at " . $minute . " min", $answers["data_" . $row . "_1"] ?? "", "°C", 1);
        }
    } elseif ($sessionNumber === 6) {
        for ($trial = 1; $trial <= 3; $trial++) {
            $add("Experiment: Actual Ruler", "Pencil trial " . $trial, $answers["data_" . $trial . "_1"] ?? "", "cm", $trial);
        }
    } elseif ($sessionNumber === 7) {
        foreach (array("A", "B", "C", "D", "E") as $index => $plant) {
            $row = $index + 1;
            $add("Experiment: Actual Ruler", "Plant " . $plant, $answers["data_" . $row . "_1"] ?? "", "cm", 1);
        }
    }

    if (!$entries) return 0;

    $delete = @$db->prepare(
        "DELETE FROM glame_measurement_logs
         WHERE user_id = ? AND session_id = ? AND tool_name LIKE 'Experiment:%'"
    );
    if ($delete) {
        $delete->bind_param("ii", $userId, $sessionNumber);
        @$delete->execute();
        $delete->close();
    }

    $insert = @$db->prepare(
        "INSERT INTO glame_measurement_logs
            (user_id, session_id, tool_name, object_name, reading_value, unit,
             trial_number, is_simulated, measured_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    if (!$insert) return 0;

    $saved = 0;
    foreach ($entries as $entry) {
        $tool = $entry["tool"];
        $object = $entry["object"];
        $value = $entry["value"];
        $unit = $entry["unit"];
        $trial = $entry["trial"];
        $insert->bind_param("iissdsii", $userId, $sessionNumber, $tool, $object, $value, $unit, $trial, $simulated);
        if (@$insert->execute()) $saved++;
    }
    $insert->close();
    return $saved;
}

/* All eight Investigate sessions use the same teacher-controlled session switch. */
$investigationTeacherId = glameGetAssignedTeacherId($conn, (int)$userId);
$sessionAccess = array_fill(1, 8, false);
for ($investigationWeek = 1; $investigationWeek <= 8; $investigationWeek++) {
    $sessionAccess[$investigationWeek] = glameSessionIsUnlocked($conn, (int)$userId, $investigationWeek);
}
$investigationEnabled = [];
foreach ($investigationSessions as $sessionKey => $sessionItem) {
    $investigationEnabled[$sessionKey] = !empty($sessionAccess[(int)$sessionItem["week"]]);
}
if ($isDetail) {
    glameRequireSessionAccess($conn, (int)$userId, (int)$investigationSessions[$investigation]["week"], "Investigate");
}

/* =====================================================
   DATABASE CONNECTION FOR INVESTIGATION PROGRESS
===================================================== */


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_investigation_progress"])
) {

    header("Content-Type: application/json");

    if ($userId <= 0) {

        echo json_encode([
            "success" => false,
            "message" => "User is not logged in."
        ]);

        exit;
    }


    $investigationType =
        trim($_POST["investigation_type"] ?? "");

    $postedInvestigationKey = trim($_POST["investigation_key"] ?? "");
    if (!isset($investigationSessions[$postedInvestigationKey])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid investigation type."]);
        exit;
    }
    $postedSessionNumber = (int)($investigationSessions[$postedInvestigationKey]["week"] ?? 0);
    if (!glameSessionIsUnlocked($conn, (int)$userId, $postedSessionNumber)) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "This session is locked by your teacher.", "locked" => true]);
        exit;
    }

    $activityName =
        trim($_POST["activity_name"] ?? "");

    $score =
        isset($_POST["score"])
        ? (int) $_POST["score"]
        : 5;

    $totalQuestions =
        isset($_POST["total_questions"])
        ? (int) $_POST["total_questions"]
        : 5;


    if (
        $investigationType !== "investigation" ||
        $activityName === ""
    ) {

        echo json_encode([
            "success" => false,
            "message" => "Investigation information is incomplete."
        ]);

        exit;
    }


    $rawAnswers = (string)($_POST["answers_json"] ?? "");
    if (strlen($rawAnswers) > 10000) $rawAnswers = substr($rawAnswers, 0, 10000);
    $submittedAnswers = json_decode($rawAnswers, true);
    if (!is_array($submittedAnswers)) $submittedAnswers = [];
    // Experiment answers are open-ended journal work. Completion is checked by
    // required fields in the browser; the saved score is a completion count,
    // not an automatic judgment of the learner's scientific conclusion.
    if (!is_array($submittedAnswers) || count($submittedAnswers) < 3) {
        http_response_code(422);
        echo json_encode(["success" => false, "message" => "Please complete the investigation report before saving."]);
        exit;
    }

    // Server-side completeness check for the session-specific journal template.
    $requiredKeys = array("conclusion", "check_quantity", "check_units", "check_data", "check_conclusion");
    $itemDefinition = $investigationSessions[$postedInvestigationKey];
    foreach (($itemDefinition["questions"] ?? array()) as $questionIndex => $questionText) {
        $requiredKeys[] = "answer_" . $questionIndex;
    }
    $tableRows = $itemDefinition["table"] ?? array();
    for ($rowIndex = 1; $rowIndex < count($tableRows); $rowIndex++) {
        for ($columnIndex = 1; $columnIndex < count($tableRows[$rowIndex]); $columnIndex++) {
            if ((string)($tableRows[$rowIndex][$columnIndex] ?? "") === "") {
                $requiredKeys[] = "data_" . $rowIndex . "_" . $columnIndex;
            }
        }
    }
    if ($postedInvestigationKey === "session6") {
        $requiredKeys = array_merge($requiredKeys, array("accepted_length", "mean_length", "range_length"));
    }
    if ($postedInvestigationKey === "session8") {
        $requiredKeys = array_merge($requiredKeys, array("hypothesis", "independent_variable", "dependent_variable", "controlled_variables"));
    }
    if (in_array($postedInvestigationKey, array("session5", "session7", "session8"), true)) {
        $requiredKeys = array_merge($requiredKeys, array("graph_title", "x_axis", "y_axis"));
    }
    $missingKeys = array();
    foreach ($requiredKeys as $requiredKey) {
        if (!isset($submittedAnswers[$requiredKey]) || trim((string)$submittedAnswers[$requiredKey]) === "") {
            $missingKeys[] = $requiredKey;
        }
    }
    if (count($missingKeys) > 0) {
        http_response_code(422);
        echo json_encode(array(
            "success" => false,
            "message" => "Complete all required journal fields, including the data table, guide questions, conclusion, and checklist before saving."
        ));
        exit;
    }
    if ($postedInvestigationKey === "session6") {
        foreach (array("accepted_length", "mean_length", "range_length") as $numericKey) {
            if (!is_numeric($submittedAnswers[$numericKey])) {
                http_response_code(422);
                echo json_encode(array("success" => false, "message" => "Enter a valid numeric accepted length, mean, and range."));
                exit;
            }
        }
    }
    $numericColumnsBySession = array(
        "session3" => array(2),
        "session4" => array(1, 2, 3),
        "session5" => array(1),
        "session6" => array(1),
        "session7" => array(1),
        "session8" => array(1, 2, 3, 4)
    );
    if (isset($numericColumnsBySession[$postedInvestigationKey])) {
        foreach ($tableRows as $rowIndex => $rowValues) {
            if ($rowIndex === 0) continue;
            foreach ($numericColumnsBySession[$postedInvestigationKey] as $numericColumn) {
                $numericKey = "data_" . $rowIndex . "_" . $numericColumn;
                if (!isset($submittedAnswers[$numericKey]) || !is_numeric($submittedAnswers[$numericKey])) {
                    http_response_code(422);
                    echo json_encode(array("success" => false, "message" => "Enter a valid numeric measurement in every required data-table cell."));
                    exit;
                }
            }
        }
    }
    $score = 5;
    $totalQuestions = 5;


    if ($totalQuestions <= 0) {
        $totalQuestions = 5;
    }


    if ($score < 0) {
        $score = 0;
    }


    if ($score > $totalQuestions) {
        $score = $totalQuestions;
    }


    $percentage =
        ($score / $totalQuestions) * 100;


    $stmt = $conn->prepare("
        INSERT INTO activity_progress
        (
            user_id,
            activity_type,
            activity_name,
            score,
            total_questions,
            percentage,
            completed_at
        )
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");


    if (!$stmt) {

        echo json_encode([
            "success" => false,
            "message" => "Database statement could not be prepared."
        ]);

        exit;
    }


    $stmt->bind_param(
        "issiid",
        $userId,
        $investigationType,
        $activityName,
        $score,
        $totalQuestions,
        $percentage
    );


    if ($stmt->execute()) {
        $answersInput = (string)($_POST["answers_json"] ?? "");
        if (strlen($answersInput) > 10000) $answersInput = substr($answersInput, 0, 10000);
        $answersDecoded = json_decode($answersInput, true);
        if (!is_array($answersDecoded)) $answersDecoded = [];
        $answersJson = json_encode($answersDecoded, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($answersJson === false) $answersJson = "{}";
        $saveSubmission = @$conn->prepare("INSERT INTO glame_investigation_submissions (teacher_id, user_id, investigation_key, activity_name, answers_json, score, total_questions, percentage, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $submissionTeacherId = $investigationTeacherId;
        $detailsSaved = false;
        if ($saveSubmission) {
            $saveSubmission->bind_param("iisssiid", $submissionTeacherId, $userId, $postedInvestigationKey, $activityName, $answersJson, $score, $totalQuestions, $percentage);
            $detailsSaved = $saveSubmission->execute();
            $saveSubmission->close();
        }

        // Save the same learner work in the structured Digital Science Journal
        // table so the teacher can review it separately from the score history.
        $journalSaved = false;
        $journalSessionId = $postedSessionNumber;
        $journalProblem = (string)($investigationSessions[$postedInvestigationKey]["problem"] ?? "");
        $journalHypothesis = trim((string)($answersDecoded["hypothesis"] ?? ""));
        $journalMaterials = (string)($investigationSessions[$postedInvestigationKey]["materials"] ?? "");
        $journalProcedure = json_encode(
            $investigationSessions[$postedInvestigationKey]["method"] ?? array(),
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $journalVariables = json_encode(array(
            "independent" => $answersDecoded["independent_variable"] ?? "",
            "dependent" => $answersDecoded["dependent_variable"] ?? "",
            "controlled" => $answersDecoded["controlled_variables"] ?? ""
        ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $journalGraphSettings = json_encode(array(
            "title" => $answersDecoded["graph_title"] ?? "",
            "x_axis" => $answersDecoded["x_axis"] ?? "",
            "y_axis" => $answersDecoded["y_axis"] ?? "",
            "data_note" => $answersDecoded["data_note"] ?? ""
        ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $journalConclusion = trim((string)($answersDecoded["conclusion"] ?? ""));
        $journalData = json_encode($answersDecoded, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($journalProcedure === false) $journalProcedure = "[]";
        if ($journalVariables === false) $journalVariables = "{}";
        if ($journalGraphSettings === false) $journalGraphSettings = "{}";
        if ($journalData === false) $journalData = "{}";
        $saveJournal = @$conn->prepare(
            "INSERT INTO glame_journals
                (user_id, session_id, problem, hypothesis, materials, procedure_text,
                 variables_json, data_table_json, graph_settings_json,
                 analysis_answers_json, conclusion, self_check_json, submitted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                problem = VALUES(problem),
                hypothesis = VALUES(hypothesis),
                materials = VALUES(materials),
                procedure_text = VALUES(procedure_text),
                variables_json = VALUES(variables_json),
                data_table_json = VALUES(data_table_json),
                graph_settings_json = VALUES(graph_settings_json),
                analysis_answers_json = VALUES(analysis_answers_json),
                conclusion = VALUES(conclusion),
                self_check_json = VALUES(self_check_json),
                submitted_at = NOW()"
        );
        if ($saveJournal) {
            $selfCheckJson = json_encode(array(
                "self_check" => array_values(array_filter($answersDecoded, function($value, $key) {
                    return strpos((string)$key, "check") !== false;
                }, ARRAY_FILTER_USE_BOTH))
            ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($selfCheckJson === false) $selfCheckJson = "{}";
            $saveJournal->bind_param("iissssssssss", $userId, $journalSessionId, $journalProblem, $journalHypothesis, $journalMaterials, $journalProcedure, $journalVariables, $journalData, $journalGraphSettings, $answersJson, $journalConclusion, $selfCheckJson);
            $journalSaved = $saveJournal->execute();
            $saveJournal->close();
        }

        $experimentMeasurementsSaved = ($detailsSaved && $journalSaved)
            ? glameSaveExperimentMeasurements($conn, $userId, $postedSessionNumber, $answersDecoded)
            : 0;
        if ($detailsSaved && $journalSaved) {
            glameMarkStepProgress($conn, $userId, $postedSessionNumber, "E", (float)$percentage);
        }
        echo json_encode([
            "success" => true,
            "message" => ($detailsSaved && $journalSaved)
                ? "Investigation and Digital Science Journal saved successfully."
                : "Your score was saved, but some journal details could not be synchronized. Please inform your teacher.",
            "measurement_records_saved" => $experimentMeasurementsSaved
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Failed to save investigation progress."
        ]);

    }


    $stmt->close();

    exit;
}



/* =====================================================
   PROFILE PHOTO / INITIAL (header + sidebar avatar)
===================================================== */

$userProfilePic = "";

if (isset($conn) && $conn instanceof mysqli && $userId) {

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

if ($profileInitial === "") {
    $profileInitial = "S";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Investigate - MeasureMate</title>
<style>
/* =====================================================
   GLAME — shared design tokens (matches index.php)
===================================================== */
:root {
    --glame-ink: #17283f;
    --glame-muted: #64748b;
    --glame-navy: #1c304b;
    --glame-blue: #294866;
    --glame-teal: #55bcae;
    --glame-teal-dark: #218d87;
    --glame-border: #dce5ee;
    --glame-shadow: 0 10px 28px rgba(23, 40, 63, .075);
    --header-h: 70px;
    --menu-size: 42px;
    --sidebar-w: min(300px, 84vw);
}

* { box-sizing: border-box; }

html { scroll-behavior: smooth; background: #f3f6fa; }

body {
    margin: 0;
    max-width: 100%;
    overflow-x: hidden;
    background: linear-gradient(135deg, #f5f7fb 0%, #edf3f7 100%);
    color: var(--glame-ink);
    font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
}

img { max-width: 100%; }

button, input { font-family: inherit; }

a:focus-visible, button:focus-visible, input:focus-visible {
    outline: 3px solid rgba(85, 188, 174, .55);
    outline-offset: 3px;
}

/* =====================================================
   TOPBAR + MENU BUTTON — matched to lessons.php / index.php
   Scoped to header.top-header and carries !important so the shared
   assets/css/glame-*.css files (linked after this stylesheet) cannot
   resize or shift the topbar. Nothing outside the topbar uses these.
===================================================== */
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
    background: rgba(255, 255, 255, .96) !important;
    color: var(--glame-ink, #172b43) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--glame-border, #dbe5ec) !important;
    border-radius: 0 !important;
    box-shadow: 0 4px 18px rgba(23, 40, 63, .045) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    backdrop-filter: blur(12px) !important;
    z-index: 1200 !important;
}
header.top-header .brand {
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%, -50%) !important;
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
    background: linear-gradient(90deg, #1685d1, #218d87, #7b55cf) !important;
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
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}
header.top-header .header-button:hover {
    background: #e5f4f1 !important;
    border-color: #c7e6e0 !important;
    transform: translateY(-1px);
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
    background: linear-gradient(135deg, #218d87, #6bc7b6) !important;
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
header.top-header .header-date { display: none !important; }

/* Menu button (hamburger / close). Fixed, vertically centred in the topbar. */
.index-menu-button {
    position: fixed !important;
    top: 14px !important; left: 16px !important;
    width: 42px !important; height: 42px !important;
    min-width: 42px !important; min-height: 42px !important;
    padding: 0 !important;
    display: flex !important;
    align-items: center !important; justify-content: center !important;
    box-sizing: border-box !important;
    border: 1px solid rgba(23, 43, 67, .18) !important;
    border-radius: 12px !important;
    background: linear-gradient(135deg, #d5eaf5 0%, #63c5b5 100%) !important;
    color: #172b43 !important;
    font-size: 23px !important;
    font-weight: 800 !important;
    line-height: 1 !important;
    box-shadow: 0 4px 12px rgba(23, 43, 67, .18) !important;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
    transition: background .2s ease, box-shadow .2s ease;
    z-index: 1210 !important;
}
@media (hover: hover) {
    .index-menu-button:hover {
        background: linear-gradient(135deg, #b9dfed 0%, #42b6a7 100%) !important;
        box-shadow: 0 5px 14px rgba(23, 43, 67, .22) !important;
    }
}

@media (max-width: 650px) {
    :root { --header-h: 66px; --menu-size: 38px; }
    header.top-header {
        padding: 8px 10px 8px 60px !important;
    }
    header.top-header .brand {
        left: 60px !important; right: auto !important;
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
    .index-menu-button {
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

.header-profile-avatar img,
.sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }

/* =====================================================
   SIDEBAR
===================================================== */
.index-sidebar {
    position: fixed !important;
    top: var(--header-h) !important;
    left: 0 !important;
    width: var(--sidebar-w) !important;
    height: calc(100vh - var(--header-h)) !important;
    height: calc(100dvh - var(--header-h)) !important;
    padding: 22px 16px 26px;
    overflow-y: auto;
    overscroll-behavior: contain;
    background: #fff;
    color: var(--glame-ink);
    border-right: 1px solid var(--glame-border);
    border-radius: 0 18px 0 0;
    box-shadow: 12px 0 32px rgba(23, 40, 63, .08);
    transform: translateX(-105%) !important;
    visibility: hidden !important;
    transition: transform .28s ease, visibility .28s ease;
    z-index: 1150 !important;
}

.index-sidebar.open { transform: translateX(0) !important; visibility: visible !important; }

.index-sidebar .sidebar-title {
    margin: 10px 12px 12px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #8493a4;
}

.index-sidebar .sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 46px;
    padding: 12px 14px;
    margin-bottom: 5px;
    border: 1px solid transparent;
    border-radius: 11px;
    color: #475a70;
    font-size: 13px;
    font-weight: 650;
    text-decoration: none;
    transition: all .2s ease;
}

.index-sidebar .sidebar-link:hover {
    background: #eef8f6;
    color: var(--glame-teal-dark);
    border-color: #d9efea;
    transform: translateX(2px);
}

.index-sidebar .sidebar-link.active {
    background: linear-gradient(110deg, var(--glame-navy), #315a70);
    color: #fff;
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}

.index-sidebar .sidebar-link-icon { width: 25px; min-width: 25px; text-align: center; font-size: 17px; }

.index-sidebar .sidebar-logout {
    display: block;
    margin-top: 8px;
    padding: 10px 12px;
    border: 1px solid transparent;
    border-radius: 10px;
    color: #b64d4d;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
}

.index-sidebar .sidebar-logout:hover { background: #fff1f0; border-color: #f8dedd; }

.index-sidebar .sidebar-profile {
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid #e9eef3;
}

.index-sidebar .sidebar-profile-user {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    margin-top: 8px;
    border-radius: 12px;
    background: #f7f9fb;
}

.index-sidebar .sidebar-avatar {
    width: 42px; height: 42px;
    flex: 0 0 auto;
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden;
    border: 1px solid #d6e8e5;
    border-radius: 50%;
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    color: var(--glame-teal-dark);
    font-size: 16px;
    font-weight: 800;
}

.index-sidebar .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.index-sidebar .sidebar-user-info strong { font-size: 14px; color: var(--glame-ink); overflow-wrap: anywhere; }
.index-sidebar .sidebar-user-info span { font-size: 12px; color: var(--glame-muted); }

.sidebar-profile-link { display: block; color: inherit; text-decoration: none; border-radius: 12px; }
.sidebar-profile-link:hover .sidebar-profile-user { background: #eefaf8; }

.index-sidebar-overlay {
    position: fixed !important;
    inset: var(--header-h) 0 0 0 !important;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
    opacity: 0;
    pointer-events: none;
    transition: opacity .25s ease;
    z-index: 1100 !important;
}

.index-sidebar-overlay.show { opacity: 1; pointer-events: auto; }

/* =====================================================
   CONTENT
===================================================== */
.index-main-content {
    min-width: 0;
    min-height: 100vh;
    padding: calc(var(--header-h) + 30px) 28px 48px;
}

.index-content-container { width: 100%; max-width: 1160px; margin: 0 auto; }

.investigate-detail { max-width: 820px; margin: 0 auto; }

/* Page intro (same as .index-page-header) */
.investigate-intro {
    position: relative;
    overflow: hidden;
    margin-bottom: 22px;
    padding: 25px 22px;
    background: #fff;
    border: 1px solid var(--glame-border);
    border-radius: 18px;
    box-shadow: var(--glame-shadow);
    text-align: center;
}

.investigate-intro::before {
    content: "";
    position: absolute;
    width: 170px; height: 170px;
    top: -100px; right: 8%;
    border: 25px solid rgba(33, 141, 135, .08);
    border-radius: 50%;
    pointer-events: none;
}

.investigate-intro h1 {
    position: relative;
    margin: 0 0 7px;
    display: flex; align-items: center; justify-content: center;
    gap: 7px;
    font-size: clamp(22px, 3vw, 28px);
    font-weight: 800;
    letter-spacing: -.5px;
    color: var(--glame-ink);
}

.investigate-intro p {
    position: relative;
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
    color: var(--glame-muted);
}

/* Investigation cards (same as .index-feature-card) */
.investigation-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.investigation-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-height: 210px;
    padding: 22px;
    background: #fff;
    border: 1px solid var(--glame-border);
    border-radius: 17px;
    box-shadow: 0 7px 20px rgba(23, 40, 63, .055);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}

.investigation-card::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #218d87, #77c9b9);
}

.investigation-card:hover {
    transform: translateY(-3px);
    border-color: #c7e5df;
    box-shadow: 0 13px 28px rgba(23, 40, 63, .09);
}

.investigation-card-icon {
    width: 51px; height: 51px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 14px;
    border: 1px solid #d9ebe7;
    border-radius: 15px;
    background: linear-gradient(135deg, #e8f7f3, #edf3fa);
    font-size: 26px;
}

.investigation-card h2 {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 800;
    line-height: 1.3;
    letter-spacing: -.35px;
    color: var(--glame-ink);
}

.investigation-card p {
    margin: 0 0 12px;
    font-size: 13px;
    line-height: 1.7;
    color: var(--glame-muted);
}

.investigation-meta { margin-bottom: 14px; font-size: 12px; font-weight: 600; color: var(--glame-muted); }

/* Buttons — shared look (same as .index-feature-button) */
.investigation-button,
.back-button,
.restart-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 11px 16px;
    border: 1px solid transparent;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
}

.investigation-button {
    margin-top: auto;
    align-self: flex-start;
    background: linear-gradient(105deg, #d9edf0, #59bfae);
    color: #102c3b;
}

.investigation-button:hover {
    background: linear-gradient(105deg, #cbe7e9, #43ad9d);
    transform: translateY(-1px);
}

.back-button {
    margin-bottom: 12px;
    background: #fff;
    border-color: var(--glame-border);
    color: var(--glame-navy);
}

.back-button:hover { background: #eef8f6; border-color: #c7e5df; color: var(--glame-teal-dark); }

.restart-button {
    background: linear-gradient(110deg, var(--glame-navy), #315a70);
    color: #fff;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}

.restart-button:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(28, 48, 75, .2); }

/* Detail page */
.detail-title {
    display: flex; align-items: center; justify-content: center;
    gap: 8px;
    margin: 0 0 14px;
    font-size: clamp(18px, 2.6vw, 22px);
    font-weight: 800;
    line-height: 1.3;
    letter-spacing: -.35px;
    text-align: center;
    color: var(--glame-ink);
}

.steps {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 6px;
    margin-bottom: 16px;
}

.step {
    min-height: 34px;
    padding: 4px 3px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 10px;
    background: #e7eef2;
    color: var(--glame-muted);
    font-size: 10px;
    line-height: 1.2;
    text-align: center;
}

.step.completed { background: #e1f3ef; color: var(--glame-teal-dark); }

.step.active {
    background: linear-gradient(110deg, var(--glame-navy), #315a70);
    color: #fff;
    font-weight: 700;
}

.detail-card {
    padding: clamp(18px, 3vw, 28px);
    background: #fff;
    border: 1px solid var(--glame-border);
    border-radius: 18px;
    box-shadow: var(--glame-shadow);
}

.detail-section-title {
    display: flex; align-items: center; justify-content: center;
    gap: 7px;
    margin: 0 0 16px;
    font-size: 19px;
    font-weight: 800;
    letter-spacing: -.3px;
    text-align: center;
    color: var(--glame-ink);
}

.clue-title { margin: 0 0 12px; font-size: 14px; font-weight: 700; color: var(--glame-ink); }

.clue-box,
.observation-box,
.explain-box {
    margin-bottom: 14px;
    padding: 13px 14px;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.65;
    color: var(--glame-ink);
}

.clue-box { background: #f4faf9; border: 1px solid #d9ebe7; }
.observation-box { background: #eef5f8; border-left: 4px solid var(--glame-blue); }
.explain-box { margin-bottom: 0; background: #edf8f6; border-left: 4px solid var(--glame-teal-dark); text-align: left; }

.clue-button {
    min-height: 44px;
    margin-bottom: 16px;
    padding: 10px 16px;
    border: 1px solid #c7e5df;
    border-radius: 10px;
    background: #e9f6f3;
    color: var(--glame-teal-dark);
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: background .2s ease, transform .2s ease;
}

.clue-button:hover { background: #d9efea; transform: translateY(-1px); }

.evidence-question { margin: 0 0 11px; font-size: 14px; font-weight: 700; line-height: 1.5; color: var(--glame-ink); }

.evidence-list { display: flex; flex-direction: column; gap: 9px; margin-bottom: 16px; }

.evidence-option {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 48px;
    padding: 12px 14px;
    border: 1px solid var(--glame-border);
    border-radius: 14px;
    background: #fbfcfd;
    font-size: 13px;
    line-height: 1.45;
    color: var(--glame-ink);
    cursor: pointer;
    transition: border-color .2s ease, background .2s ease;
}

.evidence-option:hover,
.evidence-option:has(input:checked) { border-color: #c7e5df; background: #eef8f6; }

.evidence-option input {
    flex: 0 0 auto;
    width: 18px; height: 18px;
    margin: 0;
    accent-color: var(--glame-teal-dark);
    cursor: pointer;
}

.check-button {
    min-height: 44px;
    padding: 11px 18px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: linear-gradient(110deg, var(--glame-navy), #315a70);
    color: #fff;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
    transition: transform .2s ease, box-shadow .2s ease;
}

.check-button:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(28, 48, 75, .2); }

.result-message {
    display: none;
    margin-top: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.5;
}

.result-message.success { display: block; background: #e6f7f2; color: #176b5a; border: 1px solid #bfe5da; }
.result-message.error { display: block; background: #fff1f0; color: #b64d4d; border: 1px solid #f8dedd; }

.next-button {
    width: 100%;
    min-height: 48px;
    margin-top: 16px;
    padding: 13px;
    border: 1px solid transparent;
    border-radius: 12px;
    background: #e7eef2;
    color: #8493a4;
    font-size: 14px;
    font-weight: 800;
    cursor: not-allowed;
    transition: background .2s ease, transform .2s ease;
}

.next-button.enabled {
    background: linear-gradient(105deg, #d9edf0, #59bfae);
    color: #102c3b;
    cursor: pointer;
}

.next-button.enabled:hover { background: linear-gradient(105deg, #cbe7e9, #43ad9d); transform: translateY(-1px); }

/* Data table */
.table-wrap {
    margin: 12px 0 16px;
    overflow-x: auto;
    border: 1px solid var(--glame-border);
    border-radius: 14px;
}

.object-table { width: 100%; border-collapse: collapse; font-size: 13px; }

.object-table th,
.object-table td { padding: 12px; border-bottom: 1px solid #e9eef3; text-align: left; }

.object-table th { background: #eef5f8; color: var(--glame-navy); font-weight: 800; }
.object-table tr:last-child td { border-bottom: 0; }

/* Completion */
.completion-card { padding: 12px 0; text-align: center; }
.completion-icon { margin-bottom: 8px; font-size: 48px; }
.completion-card h2 { margin: 0 0 8px; font-size: 20px; font-weight: 800; color: var(--glame-ink); }
.completion-card p { margin: 0 0 18px; font-size: 14px; line-height: 1.7; color: var(--glame-muted); }

/* =====================================================
   RESPONSIVE
===================================================== */
@media (max-width: 900px) {
    .index-main-content { padding-left: 18px; padding-right: 18px; }
}

@media (max-width: 650px) {
    .index-main-content { padding: calc(var(--header-h) + 18px) 12px 30px; }

    .investigate-intro { padding: 22px 16px; }
    .investigation-grid { grid-template-columns: 1fr; }
    .investigation-card { min-height: 0; padding: 20px; }
    .investigation-button { align-self: stretch; }
    .steps { gap: 3px; }
    .step { font-size: 9px; }
    .detail-card { padding: 16px 14px; }
}

@media (max-width: 380px) {
    .step { font-size: 8px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
    }
}

/* TPIC investigation journal */
.eyebrow{margin:0 0 8px;color:var(--glame-teal-dark);font-size:11px;font-weight:850;letter-spacing:1.1px;text-transform:uppercase}
.investigate-intro{padding:28px;margin-bottom:22px;border:1px solid var(--glame-border);border-radius:20px;background:#fff;box-shadow:var(--glame-shadow)}
.investigate-intro h1{margin:0 0 8px;font-size:clamp(26px,4vw,36px);color:var(--glame-navy)}
.investigate-intro>p:not(.eyebrow){max-width:760px;color:var(--glame-muted);line-height:1.7}
.section-heading h2{margin:18px 0 4px;font-size:22px;color:var(--glame-navy)}
.section-heading p{margin:0 0 16px;color:var(--glame-muted);line-height:1.6}
.investigation-card{display:flex;flex-direction:column;gap:8px}
.investigation-card h2{margin:0;font-size:18px;line-height:1.35}
.investigation-card>p:not(.eyebrow){margin:0;color:var(--glame-muted);line-height:1.6}
.investigation-card .investigation-button{margin-top:auto}
.experiment-card{padding:0;overflow:hidden}
.experiment-section{padding:22px 24px;border-bottom:1px solid var(--glame-border)}
.experiment-section:last-child{border-bottom:0}
.experiment-section h2{margin:0 0 10px;font-size:19px;color:var(--glame-navy)}
.experiment-section p,.experiment-section li{color:#53657a;font-size:14px;line-height:1.7}.experiment-section .panuto{padding:11px 13px;border-radius:10px;background:#f0f7f8;color:#385568}
.experiment-section ol{padding-left:22px;margin:8px 0}
.experiment-section li{padding:3px 0}
.object-table td{vertical-align:middle;min-width:115px}.table-title{margin:14px 0 8px;color:var(--glame-navy);font-weight:800}
.journal-input{width:100%;min-width:90px;min-height:40px;padding:9px 10px;border:1px solid #cfdbe5;border-radius:9px;background:#fff;color:var(--glame-ink);font:inherit}
.journal-input:focus{outline:3px solid rgba(85,188,174,.25);border-color:var(--glame-teal-dark)}
.full-input{display:block;margin:7px 0 15px}
.field-label{display:block;margin:15px 0 5px;color:var(--glame-navy);font-size:13px;font-weight:750;line-height:1.5}
.journal-answer{resize:vertical;min-height:72px}
.check-row{display:flex;align-items:flex-start;gap:10px;margin:12px 0;color:#43566b;font-size:14px;line-height:1.5}
.check-row input{width:18px;height:18px;flex:0 0 auto;accent-color:var(--glame-teal-dark)}
.self-check .check-button{margin-top:12px}
@media(max-width:650px){.investigate-intro{padding:20px 16px}.experiment-section{padding:18px 14px}.object-table{font-size:12px}.object-table th,.object-table td{padding:8px}.investigation-card{min-height:0}}

    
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
<link rel="stylesheet" href="assets/css/glame-mobile.css?v=1">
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

<button class="index-menu-button" id="investigateMenuButton" onclick="toggleInvestigateSidebar()" aria-label="Open navigation menu" aria-controls="investigateSidebar" aria-expanded="false" type="button">☰</button>
<header class="top-header">
    <a href="index.php?page=home" class="brand" aria-label="GLAME home">
        <div class="brand-logo"><img src="./G-logo.png" alt="GLAME Logo"></div>
        <div class="brand-text">
            <div class="brand-name">GLAME</div>
            <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
        </div>
    </a>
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

<aside class="index-sidebar" id="investigateSidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link " href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link " href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link " href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
    <a class="sidebar-link active" href="investigate.php"><span class="sidebar-link-icon">🔎</span><span>Explore</span></a>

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

<div
    class="index-sidebar-overlay"
    id="investigateOverlay"
    onclick="closeInvestigateSidebar()"
></div>
<main class="index-main-content">

    <div class="index-content-container">


<?php if (!$isDetail): ?>
    <section class="investigate-intro">
        <p class="eyebrow">GLAME · STEP 5 OF 5</p>
        <h1>🔎 Investigate</h1>
        <p>Use what you learned in Games, Lessons, Activities, and Measure to answer a science question. Record your results and explain what they show.</p>
        <div class="steps" aria-label="GLAME learning steps">
            <div class="step">G · Games</div><div class="step">L · Lessons</div><div class="step">A · Activities</div><div class="step">M · Measure</div><div class="step active">E · Experiment</div>
        </div>
    </section>
    <?php if ($investigationTeacherId <= 0): ?>
        <div class="detail-card" style="margin:16px 0;"><strong>Join your teacher's classroom first</strong><p>Your teacher controls which investigations are available. Join using the classroom code in your Profile.</p><a href="profile.php" class="investigation-button">Go to Profile</a></div>
    <?php else: ?>
        <div class="section-heading"><h2>Choose your investigation</h2><p>There are eight investigations. Complete them in session order and use your own measurements when real tools are available.</p></div>
        <section class="investigation-grid">
        <?php foreach ($investigationSessions as $key => $item): $sessionOpen = !empty($investigationEnabled[$key]); ?>
            <article class="investigation-card">
                <div class="investigation-card-icon"><?= $item["icon"] ?></div>
                <p class="eyebrow">SESSION <?= (int)$item["week"] ?></p>
                <h2><?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?></h2>
                <p><?= htmlspecialchars($item["overview"], ENT_QUOTES, "UTF-8") ?></p>
                <div class="investigation-meta">📘 Grade 7 Science · Experiment</div>
                <?php if ($sessionOpen): ?>
                    <a href="investigate.php?investigation=<?= urlencode($key) ?>" class="investigation-button">Start investigation →</a>
                <?php else: ?>
                    <span class="investigation-button" aria-disabled="true" style="opacity:.58;cursor:not-allowed;background:#64748b;">🔒 Locked by your teacher</span>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php else: $item = $investigationSessions[$investigation]; ?>
    <div class="investigate-detail">
        <a href="investigate.php" class="back-button">← All Investigations</a>
        <p class="eyebrow">SESSION <?= (int)$item["week"] ?> · EXPERIMENT</p>
        <h1 class="detail-title"><?= $item["icon"] ?> <?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?></h1>
        <div class="steps" aria-label="GLAME learning steps">
            <div class="step">G · Games</div><div class="step">L · Lessons</div><div class="step">A · Activities</div><div class="step">M · Measure</div><div class="step active">E · Experiment</div>
        </div>
        <section class="detail-card experiment-card">
            <div class="experiment-section"><h2>1. Aim / Problem</h2><p><?= htmlspecialchars($item["problem"], ENT_QUOTES, "UTF-8") ?></p><p><?= htmlspecialchars($item["overview"], ENT_QUOTES, "UTF-8") ?></p></div>
            <div class="experiment-section"><h2>2. Materials / Equipment</h2><p><?= htmlspecialchars($item["materials"], ENT_QUOTES, "UTF-8") ?></p></div>
            <div class="experiment-section"><h2>3. Method / Procedure</h2><ol><?php foreach ($item["method"] as $instruction): ?><li><?= htmlspecialchars($instruction, ENT_QUOTES, "UTF-8") ?></li><?php endforeach; ?></ol><p class="panuto"><strong>Panuto:</strong></p><ol class="method_tl" lang="tl-PH"><?php foreach ($item["method_tl"] as $instruction): ?><li><?= htmlspecialchars($instruction, ENT_QUOTES, "UTF-8") ?></li><?php endforeach; ?></ol></div>
            <?php if ($investigation === "session8"): ?>
            <div class="experiment-section"><h2>Investigation Plan</h2>
                <label class="field-label" for="hypothesis">Hypothesis (If the string gets longer, then...)</label><textarea class="journal-input full-input" id="hypothesis" name="hypothesis" rows="2" placeholder="If the string gets longer, then..."></textarea>
                <p><strong>Variables:</strong> The independent variable is the string length. The dependent variable is the time for 10 swings. Keep the mass of the bob and the release angle the same.</p>
                <label class="field-label" for="independentVariable">Independent variable</label><input class="journal-input full-input" id="independentVariable" name="independent_variable" value="String length (cm)">
                <label class="field-label" for="dependentVariable">Dependent variable</label><input class="journal-input full-input" id="dependentVariable" name="dependent_variable" value="Time for 10 swings (s)">
                <label class="field-label" for="controlledVariables">Controlled variables</label><input class="journal-input full-input" id="controlledVariables" name="controlled_variables" value="Mass of bob and release angle">
            </div>
            <?php endif; ?>
            <div class="experiment-section"><h2>4. Results / Data</h2><p>Use your results from the Measure step. Write the correct unit in every measurement. Values from a virtual activity must be marked <strong>simulated</strong>. Do not make up real measurements.</p>
                <p class="table-title"><strong>Data Table: <?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?></strong></p><div class="table-wrap"><table class="object-table"><thead><tr><?php foreach ($item["table"][0] as $heading): ?><th><?= htmlspecialchars($heading, ENT_QUOTES, "UTF-8") ?></th><?php endforeach; ?></tr></thead><tbody>
                <?php for ($r=1; $r<count($item["table"]); $r++): ?><tr><?php foreach ($item["table"][$r] as $c=>$cell): ?><td><?php if ($cell !== ""): ?><span><?= htmlspecialchars($cell, ENT_QUOTES, "UTF-8") ?></span><?php else: ?><input class="journal-input" type="<?= ($investigation === "session2" || ($investigation === "session3" && $c === 1)) ? "text" : "number" ?>" <?= ($investigation !== "session2" && !($investigation === "session3" && $c === 1)) ? 'step="any"' : "" ?> <?= (($investigation === "session4" && $c === 3) || ($investigation === "session8" && $c === 4)) ? "readonly" : "" ?> name="data_<?= $r ?>_<?= $c ?>" aria-label="Row <?= $r ?>, column <?= $c+1 ?>" placeholder="Enter result"><?php endif; ?></td><?php endforeach; ?></tr><?php endfor; ?>
                </tbody></table></div>
                <?php if ($investigation === "session6"): ?>
                    <div class="measure-stat-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-top:14px;">
                        <label class="field-label" for="acceptedLength">Teacher-verified accepted length (cm)<input id="acceptedLength" class="journal-input" type="number" min="0" step="0.01" name="accepted_length" placeholder="Enter the value given by your teacher"></label>
                        <label class="field-label" for="meanLength">Automatically calculated mean (cm)<input id="meanLength" class="journal-input" type="text" name="mean_length" readonly placeholder="Enter three trials"></label>
                        <label class="field-label" for="rangeLength">Automatically calculated range (cm)<input id="rangeLength" class="journal-input" type="text" name="range_length" readonly placeholder="Enter three trials"></label>
                    </div>
                    <p id="session6StatsMessage" class="measure-inline-note">Enter all three actual measurements. The mean and range will be calculated automatically.</p>
                <?php endif; ?>
                <label class="field-label" for="dataNote">Data note</label><input id="dataNote" class="journal-input full-input" type="text" name="data_note" placeholder="Write Real or Simulated and add any useful note">
                <?php if (in_array($investigation, ["session5", "session7", "session8"], true)): ?>
                    <label class="field-label" for="graphTitle">Graph title</label><input id="graphTitle" class="journal-input full-input" name="graph_title" type="text" value="<?= $investigation === "session7" ? "Comparison of Plant Heights" : ($investigation === "session8" ? "Pendulum Length vs. Mean Time" : ($investigation === "session5" ? "Cooling Water Temperature Over Time" : "")) ?>" placeholder="Write a clear title for your graph">
                    <label class="field-label" for="xAxis">X-axis label and unit</label><input id="xAxis" class="journal-input full-input" name="x_axis" type="text" value="<?= $investigation === "session7" ? "Plant" : ($investigation === "session8" ? "String length (cm)" : ($investigation === "session5" ? "Time (min)" : "")) ?>" placeholder="Example: Time (min)">
                    <label class="field-label" for="yAxis">Y-axis label and unit</label><input id="yAxis" class="journal-input full-input" name="y_axis" type="text" value="<?= $investigation === "session7" ? "Height (cm)" : ($investigation === "session8" ? "Mean time for 10 swings (s)" : ($investigation === "session5" ? "Temperature (°C)" : "")) ?>" placeholder="Example: Temperature (°C)">
                    <?php if ($investigation === "session7"): ?>
                        <div style="margin-top:14px;">
                            <button type="button" class="check-button" id="generatePlantGraph">Generate Bar Graph</button>
                            <div id="plantGraphOutput" class="plant-graph-output" aria-live="polite" style="margin-top:14px;min-height:90px;padding:14px;border:1px solid #dce5ee;border-radius:12px;background:#f8fafc;">
                                <p style="margin:0;color:#64748b;">Enter the five actual plant heights, then generate your bar graph.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="experiment-section"><h2>5. Analysis Questions</h2><p>Answer in your own words. Use your table as evidence.</p>
                <?php foreach ($item["questions"] as $q=>$question): ?><label class="field-label" for="answer<?= $q ?>"><?= ($q+1).". ".htmlspecialchars($question, ENT_QUOTES, "UTF-8") ?></label><textarea class="journal-input full-input journal-answer" id="answer<?= $q ?>" name="answer_<?= $q ?>" rows="2" placeholder="Type your answer here..."></textarea><?php endforeach; ?>
            </div>
            <div class="experiment-section"><h2>6. Conclusion</h2><p>Use your results to support your answer. Different correct results may lead to different conclusions.</p><label class="field-label" for="conclusion">Complete your conclusion</label><textarea class="journal-input full-input" id="conclusion" name="conclusion" rows="4" placeholder="<?= htmlspecialchars($item["conclusion"], ENT_QUOTES, "UTF-8") ?>"></textarea></div>
            <div class="experiment-section self-check"><h2>Before you save</h2>
                <label class="check-row"><input type="checkbox" name="check_quantity" value="yes"> I answered the investigation question.</label>
                <label class="check-row"><input type="checkbox" name="check_units" value="yes"> I included the correct units.</label>
                <label class="check-row"><input type="checkbox" name="check_data" value="yes"> I used the data in my table.</label>
                <label class="check-row"><input type="checkbox" name="check_conclusion" value="yes"> I explained what the results show.</label>
                <button type="button" class="check-button" id="saveJournalButton" onclick="saveTpicJournal()">Save my investigation</button>
                <div id="journalSaveMessage" class="result-message" role="status" aria-live="polite"></div>
            </div>
        </section>
    </div>
<?php endif; ?>


    </div>

</main>


<script>
/* ===== INLINED FROM assets/js/app.js ===== */

</script>


<script>

    /* =====================================================
       SIDEBAR
    ===================================================== */

    function setInvestigateSidebar(shouldOpen) {

        const sidebar =
            document.getElementById("investigateSidebar");

        const overlay =
            document.getElementById("investigateOverlay");

        const button =
            document.getElementById("investigateMenuButton");

        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.toggle("open", shouldOpen);

        overlay.classList.toggle("show", shouldOpen);

        if (button) {

            button.setAttribute(
                "aria-expanded",
                shouldOpen ? "true" : "false"
            );

            button.setAttribute(
                "aria-label",
                shouldOpen
                    ? "Close navigation menu"
                    : "Open navigation menu"
            );

            button.textContent = shouldOpen ? "×" : "☰";
        }

        document.body.style.overflow =
            shouldOpen && window.innerWidth <= 900
                ? "hidden"
                : "";
    }


    function toggleInvestigateSidebar() {

        const sidebar =
            document.getElementById("investigateSidebar");

        setInvestigateSidebar(
            !(sidebar && sidebar.classList.contains("open"))
        );
    }


    function closeInvestigateSidebar() {

        setInvestigateSidebar(false);
    }


    document
        .querySelectorAll("#investigateSidebar a")
        .forEach(function(link) {

            link.addEventListener(
                "click",
                closeInvestigateSidebar
            );

        });


    document.addEventListener("keydown", function(event) {

        if (event.key === "Escape") {
            closeInvestigateSidebar();
        }

    });


    window.addEventListener("resize", function() {

        if (window.innerWidth > 900) {
            closeInvestigateSidebar();
        }

    });


    /* =====================================================
       PLANT INVESTIGATION
    ===================================================== */

    function goToPlantStep(step) {

        window.location.href =
            "investigate.php?investigation=plant&step=" + step;
    }


    function revealPlantClue() {

        const clue =
            document.getElementById("plantClue");

        if (clue) {

            clue.style.display = "block";

        }

    }


    /* =====================================================
       PLANT STEP 1
    ===================================================== */

    function checkPlantObserve() {

        const selected =
            document.querySelector(
                'input[name="observe"]:checked'
            );

        const result =
            document.getElementById("observeResult");

        const next =
            document.getElementById("observeNext");


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer first.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! One plant receives sunlight while the other receives little or no sunlight.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Not quite. Look carefully at the difference between the two plants.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       PLANT STEP 2
    ===================================================== */

    function checkQuestion() {

        const selected =
            document.querySelector(
                'input[name="question"]:checked'
            );

        const result =
            document.getElementById("questionResult");

        const next =
            document.getElementById("questionNext");


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer first.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! The investigation question is: Why does a plant need sunlight?";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Not quite. Think about what we are trying to discover about the plant.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       PLANT STEP 3
       CORRECT ANSWERS = sunny + dark + water
       color MUST NOT be selected
    ===================================================== */

    function checkPlantEvidence() {

        const selected =
            document.querySelectorAll(
                'input[name="plantEvidence"]:checked'
            );

        const result =
            document.getElementById(
                "plantEvidenceResult"
            );

        const next =
            document.getElementById(
                "plantNextButton"
            );


        let hasSunny = false;
        let hasDark = false;
        let hasWater = false;
        let hasWrong = false;


        selected.forEach(function(item) {

            if (item.value === "sunny") {
                hasSunny = true;
            }

            if (item.value === "dark") {
                hasDark = true;
            }

            if (item.value === "water") {
                hasWater = true;
            }

            if (item.value === "color") {
                hasWrong = true;
            }

        });


        if (selected.length === 0) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select the evidence that helps answer the investigation question.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (
            hasSunny &&
            hasDark &&
            hasWater &&
            !hasWrong &&
            selected.length === 3
        ) {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Excellent! You selected all the correct evidence.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Not quite. You must select all three useful pieces of evidence and leave the unrelated pot-color evidence unchecked.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       PLANT STEP 4
    ===================================================== */

    function checkDiscover() {

        const selected =
            document.querySelector(
                'input[name="discover"]:checked'
            );

        const result =
            document.getElementById("discoverResult");

        const next =
            document.getElementById("discoverNext");


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! Sunlight helps plants grow and stay healthy.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Try again. Look at the evidence from the investigation.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       CLASSROOM INVESTIGATION
    ===================================================== */

    function goToClassroomStep(step) {

        window.location.href =
            "investigate.php?investigation=classroom&step=" + step;
    }


    function revealClassroomClue() {

        const clue =
            document.getElementById("classroomClue");

        if (clue) {

            clue.style.display = "block";

        }

    }


    /* =====================================================
       CLASSROOM STEP 1
    ===================================================== */

    function checkClassroomObserve() {

        const selected =
            document.querySelector(
                'input[name="classroomObserve"]:checked'
            );

        const result =
            document.getElementById(
                "classroomObserveResult"
            );

        const next =
            document.getElementById(
                "classroomObserveNext"
            );


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer first.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! The ruler has the largest measurement at 30 cm.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Not quite. Compare the four measurements carefully.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       CLASSROOM STEP 2
    ===================================================== */

    function checkClassroomQuestion() {

        const selected =
            document.querySelector(
                'input[name="classroomQuestion"]:checked'
            );

        const result =
            document.getElementById(
                "classroomQuestionResult"
            );

        const next =
            document.getElementById(
                "classroomQuestionNext"
            );


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer first.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! We are investigating which object is the longest.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ That is not the investigation question. Look at the measurements.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       CLASSROOM STEP 3
       ALL FOUR MEASUREMENTS ARE REQUIRED
    ===================================================== */

    function checkClassroomEvidence() {

        const selected =
            document.querySelectorAll(
                'input[name="classroomEvidence"]:checked'
            );

        const result =
            document.getElementById(
                "classroomEvidenceResult"
            );

        const next =
            document.getElementById(
                "classroomNextButton"
            );


        let hasRuler = false;
        let hasPencil = false;
        let hasNotebook = false;
        let hasBook = false;


        selected.forEach(function(item) {

            if (item.value === "ruler") {
                hasRuler = true;
            }

            if (item.value === "pencil") {
                hasPencil = true;
            }

            if (item.value === "notebook") {
                hasNotebook = true;
            }

            if (item.value === "book") {
                hasBook = true;
            }

        });


        if (
            hasRuler &&
            hasPencil &&
            hasNotebook &&
            hasBook &&
            selected.length === 4
        ) {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Excellent! You selected all four measurements needed to compare the objects.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Not quite. Select all four measurements so you can compare the objects correctly.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       CLASSROOM STEP 4
    ===================================================== */

    function checkLongestObject() {

        const selected =
            document.querySelector(
                'input[name="longestObject"]:checked'
            );

        const result =
            document.getElementById(
                "longestResult"
            );

        const next =
            document.getElementById(
                "longestNext"
            );


        if (!selected) {

            result.className =
                "result-message error";

            result.innerHTML =
                "⚠️ Please select an answer.";

            next.disabled = true;
            next.classList.remove("enabled");

            return;
        }


        if (selected.value === "correct") {

            result.className =
                "result-message success";

            result.innerHTML =
                "✅ Correct! The ruler is 30 cm long, making it the longest object.";

            next.disabled = false;
            next.classList.add("enabled");

        } else {

            result.className =
                "result-message error";

            result.innerHTML =
                "❌ Try again. Compare all four measurements.";

            next.disabled = true;
            next.classList.remove("enabled");
        }

    }


    /* =====================================================
       EXTRA PROTECTION
       PREVENTS DIRECT NEXT-STEP URL ACCESS
       WITHOUT COMPLETING THE PREVIOUS ANSWER.
    ===================================================== */

    document.addEventListener("DOMContentLoaded", function() {

        const params =
            new URLSearchParams(window.location.search);

        const investigation =
            params.get("investigation");

        const currentStep =
            parseInt(params.get("step") || "1", 10);


        /*
         * This prevents a student from simply typing
         * step=3, step=4, or step=5 in the URL.
         *
         * Because the previous answer is checked on the
         * current page, the browser stores temporary
         * completion flags in sessionStorage.
         */

        if (investigation === "plant") {

            if (
                currentStep >= 2 &&
                sessionStorage.getItem("plantStep1Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=plant&step=1";

                return;
            }


            if (
                currentStep >= 3 &&
                sessionStorage.getItem("plantStep2Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=plant&step=2";

                return;
            }


            if (
                currentStep >= 4 &&
                sessionStorage.getItem("plantStep3Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=plant&step=3";

                return;
            }


            if (
                currentStep >= 5 &&
                sessionStorage.getItem("plantStep4Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=plant&step=4";

                return;
            }

        }


        if (investigation === "classroom") {

            if (
                currentStep >= 2 &&
                sessionStorage.getItem("classroomStep1Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=classroom&step=1";

                return;
            }


            if (
                currentStep >= 3 &&
                sessionStorage.getItem("classroomStep2Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=classroom&step=2";

                return;
            }


            if (
                currentStep >= 4 &&
                sessionStorage.getItem("classroomStep3Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=classroom&step=3";

                return;
            }


            if (
                currentStep >= 5 &&
                sessionStorage.getItem("classroomStep4Complete") !== "1"
            ) {

                window.location.href =
                    "investigate.php?investigation=classroom&step=4";

                return;
            }

        }

    });


    /*
     * Override the navigation functions so a step is only
     * opened after the previous step has been completed.
     */

    const originalGoToPlantStep = goToPlantStep;

    goToPlantStep = function(step) {

        if (step === 2) {

            if (
                sessionStorage.getItem("plantStep1Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 3) {

            if (
                sessionStorage.getItem("plantStep2Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 4) {

            if (
                sessionStorage.getItem("plantStep3Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 5) {

            if (
                sessionStorage.getItem("plantStep4Complete") !== "1"
            ) {

                return;
            }
        }


        originalGoToPlantStep(step);
    };


    const originalGoToClassroomStep = goToClassroomStep;

    goToClassroomStep = function(step) {

        if (step === 2) {

            if (
                sessionStorage.getItem("classroomStep1Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 3) {

            if (
                sessionStorage.getItem("classroomStep2Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 4) {

            if (
                sessionStorage.getItem("classroomStep3Complete") !== "1"
            ) {

                return;
            }
        }


        if (step === 5) {

            if (
                sessionStorage.getItem("classroomStep4Complete") !== "1"
            ) {

                return;
            }
        }


        originalGoToClassroomStep(step);
    };


</script>


<script>

    /*
     * Save successful answers.
     *
     * These functions are attached after the main functions
     * so the existing checking behavior remains unchanged.
     */

    const originalCheckPlantObserve = checkPlantObserve;

    checkPlantObserve = function() {

        originalCheckPlantObserve();


        const selected =
            document.querySelector(
                'input[name="observe"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "plantStep1Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "plantStep1Complete"
            );

        }

    };


    const originalCheckQuestion = checkQuestion;

    checkQuestion = function() {

        originalCheckQuestion();


        const selected =
            document.querySelector(
                'input[name="question"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "plantStep2Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "plantStep2Complete"
            );

        }

    };


    const originalCheckPlantEvidence = checkPlantEvidence;

    checkPlantEvidence = function() {

        originalCheckPlantEvidence();


        const selected =
            document.querySelectorAll(
                'input[name="plantEvidence"]:checked'
            );


        let hasSunny = false;
        let hasDark = false;
        let hasWater = false;
        let hasWrong = false;


        selected.forEach(function(item) {

            if (item.value === "sunny") {
                hasSunny = true;
            }

            if (item.value === "dark") {
                hasDark = true;
            }

            if (item.value === "water") {
                hasWater = true;
            }

            if (item.value === "color") {
                hasWrong = true;
            }

        });


        if (
            hasSunny &&
            hasDark &&
            hasWater &&
            !hasWrong &&
            selected.length === 3
        ) {

            sessionStorage.setItem(
                "plantStep3Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "plantStep3Complete"
            );

        }

    };


    const originalCheckDiscover = checkDiscover;

    checkDiscover = function() {

        originalCheckDiscover();


        const selected =
            document.querySelector(
                'input[name="discover"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "plantStep4Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "plantStep4Complete"
            );

        }

    };


    const originalCheckClassroomObserve =
        checkClassroomObserve;

    checkClassroomObserve = function() {

        originalCheckClassroomObserve();


        const selected =
            document.querySelector(
                'input[name="classroomObserve"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "classroomStep1Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "classroomStep1Complete"
            );

        }

    };


    const originalCheckClassroomQuestion =
        checkClassroomQuestion;

    checkClassroomQuestion = function() {

        originalCheckClassroomQuestion();


        const selected =
            document.querySelector(
                'input[name="classroomQuestion"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "classroomStep2Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "classroomStep2Complete"
            );

        }

    };


    const originalCheckClassroomEvidence =
        checkClassroomEvidence;

    checkClassroomEvidence = function() {

        originalCheckClassroomEvidence();


        const selected =
            document.querySelectorAll(
                'input[name="classroomEvidence"]:checked'
            );


        let hasRuler = false;
        let hasPencil = false;
        let hasNotebook = false;
        let hasBook = false;


        selected.forEach(function(item) {

            if (item.value === "ruler") {
                hasRuler = true;
            }

            if (item.value === "pencil") {
                hasPencil = true;
            }

            if (item.value === "notebook") {
                hasNotebook = true;
            }

            if (item.value === "book") {
                hasBook = true;
            }

        });


        if (
            hasRuler &&
            hasPencil &&
            hasNotebook &&
            hasBook &&
            selected.length === 4
        ) {

            sessionStorage.setItem(
                "classroomStep3Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "classroomStep3Complete"
            );

        }

    };


    const originalCheckLongestObject =
        checkLongestObject;

    checkLongestObject = function() {

        originalCheckLongestObject();


        const selected =
            document.querySelector(
                'input[name="longestObject"]:checked'
            );


        if (
            selected &&
            selected.value === "correct"
        ) {

            sessionStorage.setItem(
                "classroomStep4Complete",
                "1"
            );

        } else {

            sessionStorage.removeItem(
                "classroomStep4Complete"
            );

        }

    };

</script>


<!-- Save the completed TPIC investigation journal -->
<script>
function saveTpicJournal() {
    const params = new URLSearchParams(window.location.search);
    const investigation = params.get('investigation') || '';
    const message = document.getElementById('journalSaveMessage');
    const button = document.getElementById('saveJournalButton');
    const required = Array.from(document.querySelectorAll('.journal-answer'));
    const conclusion = document.getElementById('conclusion');
    const checks = Array.from(document.querySelectorAll('.self-check input[type="checkbox"]'));
    const dataFields = Array.from(document.querySelectorAll('input[name^="data_"]'));
    const missingAnswers = required.some(field => !field.value.trim());
    const missingData = dataFields.some(field => !field.value.trim());
    const session6Incomplete = investigation === 'session6' && ['acceptedLength','meanLength','rangeLength'].some(id => !document.getElementById(id)?.value.trim());
    const session8PlanIncomplete = investigation === 'session8' && ['hypothesis','independentVariable','dependentVariable','controlledVariables'].some(id => !document.getElementById(id)?.value.trim());
    const graphIncomplete = ['graphTitle','xAxis','yAxis'].some(id => document.getElementById(id) && !document.getElementById(id).value.trim());
    if (missingAnswers || missingData || session6Incomplete || session8PlanIncomplete || graphIncomplete || !conclusion.value.trim() || checks.some(check => !check.checked)) {
        message.className = 'result-message error';
        message.textContent = 'Complete the data table, answer every guide question, fill in the required graph or calculation fields, write your conclusion, and tick all four checks before saving.';
        return;
    }
    const answers = {};
    document.querySelectorAll('input[name], textarea[name]').forEach(field => {
        if (field.type === 'checkbox') { if (field.checked) answers[field.name] = field.value; }
        else answers[field.name] = field.value;
    });
    const completedFields = required.length + 1 + checks.filter(c => c.checked).length;
    const formData = new FormData();
    formData.append('save_investigation_progress', '1');
    formData.append('investigation_type', 'investigation');
    formData.append('activity_name', document.querySelector('.detail-title')?.textContent.trim() || 'Science Investigation');
    formData.append('investigation_key', investigation);
    formData.append('answers_json', JSON.stringify(answers));
    formData.append('score', String(Math.min(5, completedFields)));
    formData.append('total_questions', '5');
    button.disabled = true;
    button.textContent = 'Saving...';
    fetch('investigate.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            message.className = data.success ? 'result-message success' : 'result-message error';
            message.textContent = data.success ? 'Your investigation was saved.' : (data.message || 'Your work could not be saved. Please try again.');
            if (data.success) { button.textContent = 'Saved'; }
            else { button.disabled = false; button.textContent = 'Save my investigation'; }
        })
        .catch(() => {
            message.className = 'result-message error';
            message.textContent = 'There was a connection problem. Please try again.';
            button.disabled = false;
            button.textContent = 'Save my investigation';
        });
}
</script>


<script>
(function () {
    const investigationKey = <?= json_encode($investigation) ?>;

    if (investigationKey === "session4") {
        [1, 2, 3].forEach(row => {
            const initialField = document.querySelector('[name="data_' + row + '_1"]');
            const finalField = document.querySelector('[name="data_' + row + '_2"]');
            const volumeField = document.querySelector('[name="data_' + row + '_3"]');
            function calculateStoneVolume() {
                const initial = initialField && initialField.value.trim() !== "" ? Number(initialField.value) : NaN;
                const final = finalField && finalField.value.trim() !== "" ? Number(finalField.value) : NaN;
                if (Number.isFinite(initial) && Number.isFinite(final) && final >= initial) {
                    if (volumeField) volumeField.value = (final - initial).toFixed(2);
                } else if (volumeField) {
                    volumeField.value = "";
                }
            }
            if (initialField) initialField.addEventListener("input", calculateStoneVolume);
            if (finalField) finalField.addEventListener("input", calculateStoneVolume);
        });
    }

    if (investigationKey === "session8") {
        [1, 2, 3, 4, 5].forEach(row => {
            const trialFields = [1, 2, 3].map(column => document.querySelector('[name="data_' + row + '_' + column + '"]'));
            const meanField = document.querySelector('[name="data_' + row + '_4"]');
            function calculatePendulumMean() {
                const values = trialFields.map(field => field && field.value.trim() !== "" ? Number(field.value) : NaN);
                if (values.every(value => Number.isFinite(value) && value >= 0)) {
                    if (meanField) meanField.value = (values.reduce((sum, value) => sum + value, 0) / values.length).toFixed(2);
                } else if (meanField) {
                    meanField.value = "";
                }
            }
            trialFields.forEach(field => { if (field) field.addEventListener("input", calculatePendulumMean); });
        });
    }

    if (investigationKey === "session6") {
        const trialFields = [1, 2, 3].map(row => document.querySelector('[name="data_' + row + '_1"]'));
        const meanField = document.getElementById("meanLength");
        const rangeField = document.getElementById("rangeLength");
        const status = document.getElementById("session6StatsMessage");
        function calculateSession6Stats() {
            const values = trialFields.map(field => field && field.value.trim() !== "" ? Number(field.value) : NaN);
            if (values.some(value => !Number.isFinite(value) || value < 0)) {
                if (meanField) meanField.value = "";
                if (rangeField) rangeField.value = "";
                if (status) status.textContent = "Enter all three actual measurements to calculate the mean and range.";
                return;
            }
            const mean = values.reduce((sum, value) => sum + value, 0) / values.length;
            const range = Math.max.apply(null, values) - Math.min.apply(null, values);
            if (meanField) meanField.value = mean.toFixed(2);
            if (rangeField) rangeField.value = range.toFixed(2);
            if (status) status.textContent = "Mean and range calculated from your three measurements. Compare the mean with the accepted length given by your teacher.";
        }
        trialFields.forEach(field => { if (field) field.addEventListener("input", calculateSession6Stats); });
    }

    if (investigationKey === "session7") {
        const button = document.getElementById("generatePlantGraph");
        const output = document.getElementById("plantGraphOutput");
        const heightFields = [1, 2, 3, 4, 5].map(row => document.querySelector('[name="data_' + row + '_1"]'));
        function generatePlantGraph() {
            if (!output) return;
            const values = heightFields.map(field => field ? Number(field.value) : NaN);
            if (values.some(value => !Number.isFinite(value) || value < 0)) {
                output.textContent = "Please enter a valid height in centimeters for Plant A, Plant B, Plant C, Plant D, and Plant E.";
                return;
            }
            output.innerHTML = "";
            const title = document.createElement("strong");
            title.textContent = document.getElementById("graphTitle")?.value || "Comparison of Plant Heights";
            title.style.display = "block";
            title.style.textAlign = "center";
            title.style.marginBottom = "12px";
            output.appendChild(title);

            const chart = document.createElement("div");
            chart.style.cssText = "height:220px;display:flex;align-items:flex-end;justify-content:space-around;gap:10px;padding:10px 8px 0;border-bottom:2px solid #94a3b8;";
            const maxValue = Math.max(1, ...values);
            values.forEach((value, index) => {
                const group = document.createElement("div");
                group.style.cssText = "flex:1;min-width:0;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px;";
                const valueLabel = document.createElement("span");
                valueLabel.textContent = value.toFixed(2) + " cm";
                valueLabel.style.cssText = "font-size:11px;font-weight:700;color:#334155;";
                const bar = document.createElement("div");
                bar.style.cssText = "width:min(48px,75%);min-height:3px;border-radius:7px 7px 0 0;background:linear-gradient(180deg,#38bdf8,#2563eb);";
                bar.style.height = Math.max(3, (value / maxValue) * 165) + "px";
                const plantLabel = document.createElement("span");
                plantLabel.textContent = "Plant " + String.fromCharCode(65 + index);
                plantLabel.style.cssText = "font-size:11px;color:#475569;font-weight:700;";
                group.appendChild(valueLabel);
                group.appendChild(bar);
                group.appendChild(plantLabel);
                chart.appendChild(group);
            });
            output.appendChild(chart);
            const axis = document.createElement("p");
            axis.textContent = (document.getElementById("xAxis")?.value || "Plant") + " · " + (document.getElementById("yAxis")?.value || "Height (cm)");
            axis.style.cssText = "text-align:center;font-size:12px;color:#64748b;margin:10px 0 0;";
            output.appendChild(axis);
        }
        if (button) button.addEventListener("click", generatePlantGraph);
        heightFields.forEach(field => { if (field) field.addEventListener("input", generatePlantGraph); });
    }

    if (investigationKey === "session8") {
        // Import the learner's saved pendulum readings from the Measure stage.
        fetch("measure_api.php?action=load", { credentials: "same-origin" })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success || !Array.isArray(data.logs)) return;
                const groups = {};
                data.logs.filter(log => Number(log.session_id) === 8 && String(log.unit) === "s")
                    .forEach(log => {
                        const match = String(log.tool_name || "").match(/(20|40|60|80|100)\s*cm/i);
                        if (!match) return;
                        const length = Number(match[1]);
                        const trial = Math.max(1, Math.min(3, Number(log.trial_number) || 1));
                        if (!groups[length]) groups[length] = { trials: {}, simulated: false };
                        groups[length].trials[trial] = Number(log.reading_value);
                        if (Number(log.is_simulated) === 1) groups[length].simulated = true;
                    });
                let imported = 0;
                [20, 40, 60, 80, 100].forEach((length, index) => {
                    const group = groups[length];
                    if (!group) return;
                    [1, 2, 3].forEach(trial => {
                        const field = document.querySelector('[name="data_' + (index + 1) + '_' + trial + '"]');
                        if (field && Number.isFinite(group.trials[trial])) field.value = String(group.trials[trial]);
                    });
                    const readings = [1, 2, 3].map(trial => group.trials[trial]).filter(Number.isFinite);
                    const meanField = document.querySelector('[name="data_' + (index + 1) + '_4"]');
                    if (meanField && readings.length) {
                        meanField.value = (readings.reduce((sum, value) => sum + value, 0) / readings.length).toFixed(2);
                    }
                    imported += readings.length;
                });
                const note = document.querySelector('[name="data_note"]');
                if (note && imported) {
                    const sessionLogs = data.logs.filter(log => Number(log.session_id) === 8 && String(log.unit) === "s");
                    const allSimulated = sessionLogs.length > 0 && sessionLogs.every(log => Number(log.is_simulated) === 1);
                    const allActual = sessionLogs.length > 0 && sessionLogs.every(log => Number(log.is_simulated) === 0);
                    note.value = allSimulated ? "Simulated practice readings imported from the Measure stage." : (allActual ? "Actual readings imported from the Measure stage." : "Mixed actual and simulated readings imported from the Measure stage; check each source in Measure.");
                }
            })
            .catch(error => console.warn("GLAME pendulum data import:", error));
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