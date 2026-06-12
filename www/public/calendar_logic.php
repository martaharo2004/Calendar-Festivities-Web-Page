<?php

//We start a new session to maintain info through pages.
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

//We ensure that the request is an AJAX request for security.
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    exit('Access denied');
}

//Composer Autoloader is loaded version PSR-4.
require __DIR__ . '/../vendor/autoload.php';
use GuzzleHttp\Client;

//New Guzzle HTTP client instance.
$client = new Client();

//Data needed to connect into the database.
$url = "https://calendarific.com/api/v2/holidays";
$api_key = '<YOUR API KEY HERE>';
$country = 'es';
//Values passed by the user using calendar.php.
$searched_year = isset($_GET['year']) ? filter_var($_GET['year'], FILTER_VALIDATE_INT) : date('Y');
$searched_month = isset($_GET['month']) ? filter_var($_GET['month'], FILTER_VALIDATE_INT) : date('m');
$searched_day = isset($_GET['day']) ? $_GET['day'] : date('d');

//Parameters needed to connect into calendarific api.
$queryParams = [
    'api_key' => $api_key,
    'country' => $country,
    'year' => $searched_year,
    'month' => $searched_month
];


//Values needed to connect with the database.
$db_host = 'mysql:3306';          // Database host
$db_user = '<USER>';             // MySQL username
$db_pass = '<PASSWORD>';             // MySQL password
$db_name = 'demo2_project_db';    // Database name


//Here we define the class Holiday, it stores data of various holidays.
class Holiday {
    public $holiday_name;     //Name of the holiday.
    public $holiday_day;      //Number of the day in which the holiday is located.
    public $holiday_month;    //Number of the month in which the holiday is located.
    public $holiday_year;     //Number of the year in which the holiday is located.

    //Constructor to initialize the class holiday.
    public function __construct($name, $day, $month, $year) {
        $this->holiday_name = $name;
        $this->holiday_day = $day;
        $this->holiday_month = $month;
        $this->holiday_year = $year;
    }
}


//Here we define the class day, it stores data of the days with holidays.
class Day {
    public $day_day;            //Number of the day found.
    public $day_month;          //Number of the month in which the day is located.
    public $day_year;           //Number of the year in which the day is located.
    public $holidays = [];  //List of holidays that a day has;

    //Constructor to initialize the class day.
    public function __construct($day, $month, $year) {
        $this->day_day = $day;
        $this->day_month = $month;
        $this->day_year = $year;
    }

    public function addHoliday(Holiday $holiday) {
        $this->holidays[] = $holiday;
    }
}


//Here we define the class month, it stores data of the month viewed.
class Month {
    public $month_month;    //Number of the month found.
    public $month_year;     //Number of the year in which the month is located.
    public $month_name;     //Name of the month found.
    public $days = [];      //List of days that a month has;

    public function __construct($month_number, $year_number) {
        $this->month_month = $month_number;
        $this->month_name = date('F', mktime(0, 0, 0, $month_number, 10));
    }

    public function addDay(Day $day) {
        $this->days[$day->day_day] = $day;
    }
}


try {

    $months = [];

    // Create a new PDO connection
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);


    //Query to search if the selected month by the user (month & year) is found in the database.
    $query = "SELECT 1 FROM Month AS m WHERE m.month_number =  :month AND m.year = :year LIMIT 1;";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':month', $searched_month, PDO::PARAM_INT);
    $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
    $stmt->execute();
    $month_searched = $stmt->fetch(PDO::FETCH_ASSOC);

    //If the selected month by the user is on the database it is retrieved from there avoiding API calls.
    if ($month_searched) {

        //Query to select the month selected by the user.
        $stmt = $pdo->prepare("SELECT 1 FROM Month WHERE month_number = :month_number AND year = :year");
        //Values needed in the query for Month.
        $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
        $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
        $stmt->execute();
        //Month data retrieved from the database.
        $query_2 = $stmt->fetch(PDO::FETCH_ASSOC);

        //If the month is found in the database, then its days will be retrieved from the database.
        if ($query_2) {

            //A new Month object is created from the data retrieved from the database.
            $months[$searched_month] = new Month($searched_month, $searched_year);

            //The days that contain holidays of the retrieved month are retrieved from the database.
            $stmt = $pdo->prepare("SELECT d.day_number FROM Day AS d WHERE d.month_number = :month_number AND d.year = :year");
            //Values needed in the query for Day.
            $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
            $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
            $stmt->execute();
            //Holiday data retrieved from the database.
            $days = $stmt->fetchAll(PDO::FETCH_ASSOC);

            //We loop through the days and a new Day object is created for each day retrieved from the database.
            foreach ($days as $searched_day) {
                $dayNumber = $searched_day['day_number'];
                $months[$searched_month]->days[$dayNumber] = new Day($dayNumber, $searched_month, $searched_year);
            }

            //If there are days found in the database, then its holidays will be retrieved from the database.
            if ($days) {

                //For each day associated with the month that contains holidays its holidays are retrieved.
                foreach ($days as $searched_day) {
                    $dayNumber = $searched_day['day_number'];
                    $stmt = $pdo->prepare("SELECT holiday_name FROM Holiday WHERE day_number = :day_number AND month_number = :month_number AND year = :year");
                    //Values needed in the query for Holiday.
                    $stmt->bindParam(':day_number', $dayNumber, PDO::PARAM_INT);
                    $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
                    $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
                    $stmt->execute();
                    //Holiday data retrieved from the database.
                    $holidays = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    //If there are found holidays in the day of the database, each holiday will be instantiated in a new Holiday object.
                    if ($holidays) {
                        //Loop for creating a Holiday object for each holiday.
                        foreach ($holidays as $holiday) {
                            $holidayObj = new Holiday($holiday['holiday_name'], $dayNumber, $searched_month, $searched_year);
                            $months[$searched_month]->days[$dayNumber]->addHoliday($holidayObj);
                        }
                    }
                }
            }
        }

        //If the elected month by the user is NOT on the database it is retrieved from the calendarific API.
    } else {

        try {
            //GET request to the Calendarific API, using the parameters defined previously
            $response = $client->request('GET', $url, ['query' => $queryParams]);
            $data = json_decode($response->getBody(), true);

            if (isset($data['response']['holidays'])) {

                //Loop that goes through all holidays found by the API call.
                foreach ($data['response']['holidays'] as $holidayData) {
                    $holidayDate = strtotime($holidayData['date']['iso']);
                    $searched_day = date('d', $holidayDate);
                    $searched_month = date('m', $holidayDate);
                    $searched_year = date('Y', $holidayDate);
                    $holidayName = $holidayData['name'];

                    //The month retrieved from the API is inserted into the database, we manage possible errors saving the info.
                    try {
                        if (!isset($months[$searched_month])) {
                            $months[$searched_month] = new Month($searched_month, $searched_year);
                            $stmt = $pdo->prepare("INSERT INTO Month (month_number, year, month_name) VALUES (:month_number, :year, :month_name)");
                            //Values to insert in the query for Month.
                            $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
                            $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
                            $stmt->bindParam(':month_name', $months[$searched_month]->month_name, PDO::PARAM_STR);
                            $stmt->execute();
                        }
                    } catch (PDOException $e) {
                        echo "There has been an error managing data.";
                    }

                    //The days retrieved from the API are inserted into the database, we manage possible errors saving the info.
                    try {
                        if (!isset($months[$searched_month]->days[$searched_day])) {
                            $months[$searched_month]->days[$searched_day] = new Day($searched_day, $searched_month, $searched_year);
                            //Values to insert in the query for Day.
                            $stmt = $pdo->prepare("INSERT INTO Day (day_number, month_number, year) VALUES (:day_number, :month_number, :year)");
                            $stmt->bindParam(':day_number', $searched_day, PDO::PARAM_INT);
                            $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
                            $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
                            $stmt->execute();
                        }
                    }catch (PDOException $e) {
                        echo "There has been an error managing data.";
                    }

                    //The holidays retrieved from the API are inserted into the database, we manage possible errors saving the info.
                    try {
                        $holiday = new Holiday($holidayName, $searched_day, $searched_month, $searched_year);
                        $months[$searched_month]->days[$searched_day]->addHoliday($holiday);
                        $stmt = $pdo->prepare("INSERT INTO Holiday (day_number, month_number, year, holiday_name) VALUES (:day_number, :month_number, :year, :holiday_name)");
                        //Values to insert in the query Holiday.
                        $stmt->bindParam(':day_number', $searched_day, PDO::PARAM_INT);
                        $stmt->bindParam(':month_number', $searched_month, PDO::PARAM_INT);
                        $stmt->bindParam(':year', $searched_year, PDO::PARAM_INT);
                        $stmt->bindParam(':holiday_name', $holidayName, PDO::PARAM_STR);
                        $stmt->execute();
                    } catch (PDOException $e) {
                        echo "There has been an error managing data.";
                    }
                }
            }

            //Here we manage the exceptions originated by the API connection.
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            echo "Error: " . $e->getMessage();
        }


    }

    //We will prepare a response for the searched month.
    $monthsArray = [];

    //Loop through months and a response for the searched month will be built.
    foreach ($months as $monthObj) {
        //If there is a match in month the data will start to be retrieved.
        if ($monthObj->month_month == $searched_month) {
            $daysArray = [];

            //Loop through day and their data will be added to the response.
            foreach ($monthObj->days as $dayObj) {
                $holidaysArray = [];

                //Loop through holiday and their data will be added to the response.
                foreach ($dayObj->holidays as $holiday) {
                    $holidaysArray[] = $holiday->holiday_name;
                }

                //Holidays are added to the day array.
                $daysArray[$dayObj->day_day] = $holidaysArray;
            }

            //Month is added to the response array.
            $monthsArray[$monthObj->month_month] = [
                'month_name' => $monthObj->month_name,
                'days' => $daysArray
            ];
        }
    }

    //If the data of the requested month exists a response is built.
    if (isset($monthsArray[$searched_month])) {
       //The response for the calendar is prepared and categorized as a success.
        $response = [
            'success' => true,
            'months' => [
                $searched_month => $monthsArray[$searched_month]
            ]
        ];
    } else {
        //Here we indicate that there is not data found and the response is a success.
        $response = ['success' => false];
    }

    //The response header is set into JSON to output the response.
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();

    //Here are caught the errors related to the database connection.
} catch (PDOException $e) {
    // Handle database errors
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}




?>