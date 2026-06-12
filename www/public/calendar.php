<?php

//A session is started, if the user is not logged it is redirected to login.
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


//We get the current year and month.
$current_Year = date('Y');
$current_Month = date('m');

//We check if the month and year are passed by GET, and they are updated if needed
if (isset($_GET['month'])) {
    $current_Month = $_GET['month'];
}
if (isset($_GET['year'])) {
    $current_Year = $_GET['year'];
}

//We will be quering results for Spain.
$country = "Spain";

//DateTime is used to acknowledge the number of days of the month shown.
$daysInMonth = (new DateTime("$current_Year-$current_Month-01"))->format('t');

// Get the first day of the month (0 = Sunday, 6 = Saturday)

//We get the first day of the month shown following this schema 0 = Sunday, 6 = Saturday.
$firstDay = date('w', strtotime("$current_Year-$current_Month-01"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>calendar</title>
    <link rel="stylesheet" href="/CSS/reset.css">
    <link rel="stylesheet" href="/CSS/calendar.css">
    <link rel="stylesheet" href="/CSS/calendar_elements.css">
</head>
<body>

<h1>Festivities calendar for <?php echo $country; ?></h1>

<div class="container">
    <div class="calendar-container">
        <!-- Navigation items that allow the user change between the months -->
        <div class="calendar-nav">
            <!-- Navigation to the previous month -->
            <a href="?month=<?php echo ($current_Month > 1) ? $current_Month - 1 : 12; ?>&year=<?php echo ($current_Month > 1) ? $current_Year : $current_Year - 1; ?>">&lt; Previous</a>
            <span><?php echo date("F Y", strtotime("$current_Year-$current_Month-01")); ?></span>
            <!-- Navigation to the next month -->
            <a href="?month=<?php echo ($current_Month < 12) ? $current_Month + 1 : 1; ?>&year=<?php echo ($current_Month < 12) ? $current_Year : $current_Year + 1; ?>">Next &gt;</a>
        </div>

        <!-- Calendar Table -->
        <table class="calendar">
            <thead>
            <tr>
                <th>Sun</th>
                <th>Mon</th>
                <th>Tue</th>
                <th>Wed</th>
                <th>Thu</th>
                <th>Fri</th>
                <th>Sat</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <?php
                //The first week will have empty cells if the month does not start on Sunday.
                for ($i = 0; $i < $firstDay; $i++) {
                    echo "<td></td>";
                }

                //The calendar showing the month is filled with days.
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $date = "$current_Year-$current_Month-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                    echo "<td><a href='#' class='day' onclick='showFestivities(\"$date\")'>$day</a></td>";


                    //We will start a new row if the week is full of days.
                    if (($firstDay + $day) % 7 == 0) {
                        echo "</tr><tr>";
                    }
                }
                ?>
            </tr>
            </tbody>
        </table>
    </div>

    <!-- Festivities Panel, the list of festivities of day X will be shown here -->
    <div class="festivities-panel">
        <h3>Festivities</h3>
        <ul id="festivities"></ul>
    </div>
</div>

<!-- Logout Button -->
<div class="logout-container">
    <form action="logout.php" method="POST">
        <button type="submit" class="logout-btn">Log Out</button>
    </form>
</div>

<script>

    //Fetching the data of the shown month and year from PHP variables.
    const current_Year = <?php echo $current_Year; ?>;
    const current_Month = <?php echo $current_Month; ?>;

    //Before executing this script we wait, then the script is loaded.
    document.addEventListener('DOMContentLoaded', function() {

        //The calendar data is fetched to retrieve the information.
        fetch(`calendar_logic.php?year=${current_Year}&month=${current_Month}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => { return response.json(); })
            .then(data => {
                //Actions if the fetch is success.
                if (data.success) {
                    //Retrieve the data of month.
                    const month_String = current_Month.toString();
                    const month_Data = data.months?.[month_String];

                    //In case month contains days, we will iterate over all the elements.
                    if (month_Data?.days) {
                        document.querySelectorAll('.day').forEach(element => {
                            const number_Of_Days = parseInt(element.textContent, 10);

                            //If the day exists the data retrieved it is a holiday and we must add the class holiday.
                            if (month_Data.days[number_Of_Days]) {
                                element.classList.add('holiday');
                            }
                        });
                    }
                }
            })
            //An error is shown if there has been an issue.
            .catch(error => { alert('Failed to load calendar data. Please try again later.'); });
    });

    /**
     * Method that shows the festivities for a selected day by the user.
     *
     * @param date Date of the day selected in a correct format.
     */
    function showFestivities(date) {
        //Based on the current (viewing) year & month the festivity is fetched.
        fetch(`calendar_logic.php?year=${new Date(date).getFullYear()}&month=${new Date(date).getMonth() + 1}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            //The response is converted to JSON.
            .then(response => response.json())
            .then(found_data => {

                //We check if the data is successful.
                if (found_data.success) {
                    const list_festivities = document.getElementById('festivities');
                    //The previous data will be erased from the view.
                    list_festivities.innerHTML = '';

                    //The data of the selected date is introduced in variables.
                    const date_searched = new Date(date);
                    const day_searched = date_searched.getDate();
                    const month_searched = found_data.months[date_searched.getMonth() + 1];

                    //A list with the festivities for the month will be created.
                    if (month_searched && month_searched.days[day_searched]) {
                        month_searched.days[day_searched].forEach(festivity => {
                            const li = document.createElement('li');
                            li.textContent = festivity;
                            list_festivities.appendChild(li);
                        });

                        //Case in which the day has no festivities.
                    } else {
                        list_festivities.innerHTML = "<li>There are no holidays in this day.</li>";
                    }

                    //Cases in which there has been an error.
                } else {
                    document.getElementById('festivities').innerHTML = "<li>Please, try again later. There has been an error.</li>";
                }
            })
            .catch(error => { document.getElementById('festivities').innerHTML = "<li>Please, try again. There has been some error.</li>"; });
    }

</script>

</body>
</html>