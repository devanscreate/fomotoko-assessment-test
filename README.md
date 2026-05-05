# Fomotoko Fullstack Engineer Assessment

This repository contains the solutions for the Fomotoko Fullstack Engineer Assessment Test.
Both tasks have been completed using **Native PHP** to demonstrate fundamental programming and logic skills without relying on large frameworks. MySQL is used for the database.

## Prerequisites
- PHP 7.4 or higher
- MySQL (Can be run via XAMPP)

---

## TASK 1: Online Store API

An API built to handle a Flash Sale scenario. It uses **Pessimistic Locking (`SELECT ... FOR UPDATE`)** in a Database Transaction to completely prevent Race Conditions and ensure the inventory never becomes a negative value during high-concurrency requests.

### 1. Database Setup
Before testing, you need to create the database and insert the initial flash sale product.
Open your terminal, navigate to the `task1` folder, and run:
```bash
cd task1
php setup.php
```
*(This will create a database named `fomotoko_assessment` and insert a product with exactly 5 quantities).*

### 2. Functional Test (Race Condition Test)
To prove the API handles race conditions properly, run the automated CLI test. This script uses `curl_multi` to simulate 50 concurrent (parallel) HTTP POST requests trying to buy 1 item each.
```bash
php test_race_condition.php
```
**Expected Output:**
You will see that out of 50 concurrent requests, exactly 5 will succeed (status 201), and 45 will fail gracefully (status 400). The final database quantity will strictly be `0`, proving that negative inventory is prevented.

---

##  Bonus Point: Publicly Accessible API
The API has been deployed and is publicly accessible. You can test the endpoints using Postman or cURL.

- **Base URL:** `http://fomotoko-devan.infinityfree.me/task1/setup.php`


## TASK 2: Hidden Item

A command-line program that calculates probable coordinate points for a hidden item based on specific navigation rules on a given grid. 

### How to Run
Navigate to the `task2` folder and execute the script:
```bash
cd task2
php hidden_item.php
```

**Expected Output:**
The program will output a list of valid `(x, y)` coordinates based on the rules (Move Up, then Right, then Down) and display a visual representation of the grid where the probable item locations are marked with a `$` symbol.
