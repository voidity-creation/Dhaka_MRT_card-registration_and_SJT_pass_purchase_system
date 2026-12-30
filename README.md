# Dhaka MRT Pass Registration and SJT Purchase System

CSE370 project. PHP, HTML and CSS with a MySQL/MariaDB database. No JavaScript and no frameworks.

## Run with XAMPP

1. Copy the `dhaka_mrt` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, choose **Import**, and import `database/dhaka_mrt.sql`.
4. Open `http://localhost/dhaka_mrt/`.

The import creates a new database called `dhaka_mrt`. The older `dhaka_mrt_24101227` and `mrt_pass_card_demo` databases are not touched. **Importing again resets `dhaka_mrt` to the sample data.**

If your MySQL has a password or another port, change it in `config/db.php`.

## Run in GitHub Codespaces

    bash dev.sh            # install what is missing, import the database, start the site
    bash dev.sh --reset    # the same, but reset the database to the sample data

Open the forwarded port **8000**. Keep the port private: the site has no login.

## Where each feature is

In every folder, `queries.php` has the SQL and rules, and the other files are pages.

| Folder in `features/` | Feature | Tables | Member |
|---|---|---|---|
| `01_passenger_registration` | Passenger registration | Passenger, Passenger_Phone, Student, Freedom_Fighter | Sumat |
| `02_card_registration` | MRT Pass card registration | MRT_Pass_Card | Sumat |
| `03_card_information` | Card information, top-up, status | MRT_Pass_Card | Sumat |
| `04_station_database` | Metro stations and exit gates | Station, Station_Exit_Gate | Samiha |
| `05_route_management` | Routes and station sequence | Route, Route_Station | Samiha |
| `06_fare_management` | Fare chart and fare changes | Fare | Samiha |
| `07_train_schedule` | Schedule and trains | Train, Schedule, Schedule_Operating_Day | Prokriti |
| `08_ticket_purchase` | Buy, view, use and cancel tickets | SJT_Ticket | Prokriti |
| `09_discounts` | Student half pass and other discounts | Discount | Prokriti |

Shared files:

- `database/dhaka_mrt.sql`: all tables and data. Search for `SECTION 06` and so on; numbers match the folders.
- `config/db.php`: database connection.
- `includes/`: page header, footer and helper functions.
- `assets/style.css`: all styling.

`Recharge` and `Trip` exist in the database, as in the schema diagram, but have no pages. A top-up changes the card balance only.

## What came from the earlier parts

| Earlier project | Now in | Main changes |
|---|---|---|
| MRT Pass Card project | 01, 02, 03 | `Full_Name` and `Phone` replaced by the schema's first name, last name and `Passenger_Phone` |
| Route Management | 04, 05 | Same station-ID form; station details can now be edited |
| Schedule project | 07 | Same trains and 589 departures; the JavaScript page is now plain PHP |

## Rules built in

- A passenger is a Student, a Freedom Fighter, or neither (disjoint, partial specialization).
- A Student card needs a Student passenger. A Senior Citizen card needs age 60 or over.
- The best discount is applied automatically. A student ID must still be valid on the travel date.
- Tickets can be bought up to 7 days ahead, and only if a train runs between the two stations that day.
- A fare change is a new row with a later `Effective_Date`, so old tickets keep their price.
- Records in use (a station with fares, a passenger with a card) cannot be deleted.

## Sample data for testing

| NID | Passenger | Uttara North to Motijheel |
|---|---|---|
| 1234567890 | General, has card MRT1001 | Tk 100 |
| 2000000002 | General, has card MRT1002 | Tk 100 |
| 3000000003 | Student | Tk 50 |
| 4000000004 | Freedom Fighter | Tk 50 |

- Passengers are fictional, and payments are simulated.
- Fares follow DMTCL's Line-6 chart as published online. Published copies disagree on Mirpur 11 to Shahbag (Tk 50 or 60); this project uses 60.
- Exit gates `Gate A` and `Gate B` are placeholders. Shahbag has no coordinates yet.
