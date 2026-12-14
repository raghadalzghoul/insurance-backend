# Insurance Portal (backend)

This is the Laravel API for my Yasmina assignment. It's for a small real estate agency:
an agent compares home insurance prices, creates a policy for a customer, and the customer
pays through Yasmina's payment page. The manager can see everyone's work and a simple report.

The Vue frontend is in a separate repo and runs on localhost:5173.

## Running it locally

I used XAMPP (PHP 8.2+ and MySQL) on Windows.

    composer install
    cp .env.example .env
    php artisan key:generate

Create a database called `insurance`, put your Yasmina client id and secret in `.env`, then:

    php artisan migrate --seed
    php artisan serve



## Accounts you can log in with

| Role    | Email | Password |
|---------|-------|----------|
| Agent   | agent2@agency.test   | password      |
| Agent   | agent1@agency.test   | password      |
| Manager | manager@agency.test   | password     |

I didn't add a register page. In a real agency staff don't sign themselves up,
and an open register would let anyone make themselves an agent.

## Endpoints

| Method | URL | What it does |
|--------|-----|--------------|
| POST | /api/login | log in |
| POST | /api/logout | log out |
| GET | /api/me | the logged in user |
| GET | /api/prices?property_cost=500000 | prices from the insurers, cheapest first |
| GET | /api/addresses/RRRC7866 | turns a short address code into a full address |
| GET | /api/policies | list with search, status filter and pages |
| POST | /api/policies | creates the policy at Yasmina and saves it |
| GET | /api/policies/{id} | one policy |
| POST | /api/policies/{id}/refresh | asks Yasmina for the latest status |
| GET | /api/reports/agents | report per agent, manager only |
| GET | /api/policies/{id}/documents | files uploaded for a policy |
| POST | /api/policies/{id}/documents | upload a file (pdf, jpg, png, max 5MB) |
| GET | /api/policies/{id}/documents/{documentId} | download a file |


Everything except login needs you to be logged in. Agents only see their own policies,
and only the manager can open the report.

## Login

I went with Sanctum in cookie mode, since the frontend and the API are both mine.
It means the user stays logged in after refreshing the page, and there's no token sitting in localStorage.

## Working with Yasmina

All the Yasmina calls live in one place, `app/Services/YasminaService.php`.
The controllers just call it.

A few things it takes care of:
- it saves the token in the cache and reuses it until it expires, instead of asking for a new one every time
- if Yasmina rejects the token (401), it gets a fresh one and tries once more
- every request has a timeout, and if Yasmina is down the user gets a clear message (503) instead of an error page
- if Yasmina says some field is wrong (422), that message goes back to the same field in the form
- if Yasmina answers with an error I didn't expect, the user gets a clean 502 message, not Yasmina's raw text
## Some decisions

I don't save the customer's IBAN. It's only needed once when creating the policy,
so there's no reason to keep bank details in our database.

The customer's details are stored on the policy itself. A policy is basically a contract
from a certain day, so I wanted it to keep the details as they were then.
Uploaded documents are saved on Laravel's private disk with a random name, so there's
no public link to them. Only the agent who owns the policy or the manager can download them.

For the frontend I used axios, plain CSS and no state library. The reasons are in the frontend README.


## Tests

php artisan test

The tests fake Yasmina's answers with `Http::fake()`, so they don't need internet or real keys.
They cover the token being reused, prices being sorted, saving a new policy,
Yasmina returning 422 and 500, and the permission rules (not logged in, agent vs manager).
...and uploading documents (file type, size, and who can download).


## Bonus

- Upload a document for a policy
- Arabic interface (RTL), switchable with English



## Hours

About 20 hours in total, including reading the assignment and the Yasmina
product guide, and a few hours learning Vue.

## AI tools

I used Claude as a helper during this assignment