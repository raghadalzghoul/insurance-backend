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

The API is now on http://localhost:8000.

## Accounts you can log in with

| Role    | Email | Password |
|---------|-------|----------|
| Agent   | ...   | ...      |
| Agent   | ...   | ...      |
| Manager | ...   | ...      |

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

Everything except login needs you to be logged in. Agents only see their own policies,
and only the manager can open the report. I check this in Laravel itself,
so typing the URL or calling the API directly doesn't get around it.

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

## Some decisions

I don't save the customer's IBAN. It's only needed once when creating the policy,
so there's no reason to keep bank details in our database.

The customer's details are stored on the policy itself. A policy is basically a contract
from a certain day, so I wanted it to keep the details as they were then.

## Things I noticed in the Yasmina docs

While testing on staging I found a few differences from the docs:
- the prices list is called `benefits` (in one place the docs call it `coverages`)
- there is a deductible (`deductible_percentage` and `minimum_deductible`), which I couldn't find in the docs
- `gender` is required when creating a policy, even though the docs say it's optional
- the address lookup doesn't always return `unit_number`

## Tests

    php artisan test

The tests fake Yasmina's answers with `Http::fake()`, so they don't need internet or real keys.
They cover the token being reused, prices being sorted, saving a new policy,
Yasmina returning 422 and 500, and the permission rules (not logged in, agent vs manager).