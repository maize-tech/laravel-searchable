<?php

use Illuminate\Support\Facades\DB;
use Maize\Searchable\Tests\Models\Article;
use Maize\Searchable\Tests\Models\Team;
use Maize\Searchable\Tests\Models\User;

it('should retrieve all users without search', function () {
    $this->createUser();
    $this->createUser();
    $this->createUser();

    $users = User::get();

    expect($users)->toHaveCount(3);
});

it('should retrieve all users with empty search', function () {
    $this->createUser();
    $this->createUser();
    $this->createUser();

    $users = User::search('')->get();

    expect($users)->toHaveCount(3);
});

it('should leave the query untouched when there is nothing to search for', function (string $search) {
    $this->createUser();

    DB::enableQueryLog();

    $query = User::query()->search($search);

    expect(DB::getQueryLog())->toBeEmpty();
    expect($query->toSql())->toEqual(User::query()->toSql());
    expect($query->getBindings())->toBeEmpty();
})->with([
    'empty string' => '',
    'blank string' => '   ',
    'empty quotes' => '""',
]);

it('should leave the query untouched when there are no searchable attributes', function () {
    Article::$searchableAttributes = [];
    Article::create(['title' => 'First']);

    DB::enableQueryLog();

    $query = Article::query()->search('first');

    expect(DB::getQueryLog())->toBeEmpty();
    expect($query->toSql())->toEqual(Article::query()->toSql());
});

it('should search columns sharing their name with an accessor', function () {
    Article::$searchableAttributes = ['title' => 5, 'subtitle'];

    Article::create(['title' => 'Green apple', 'subtitle' => 'Fruit']);
    Article::create(['title' => 'Fruit', 'subtitle' => 'Red cherry']);
    Article::create(['title' => 'Other']);

    expect(Article::search('fruit')->pluck('title')->all())->toEqual(['Fruit', 'Green apple']);
});

it('should search relationships without return type', function () {
    Article::$searchableAttributes = ['owner.name'];

    Article::create(['title' => 'First', 'team_id' => $this->createTeam(['name' => 'Rocket team'])->id]);
    Article::create(['title' => 'Second', 'team_id' => $this->createTeam()->id]);

    expect(Article::search('rocket')->pluck('title')->all())->toEqual(['First']);
});

it('should filter users with search', function () {
    $this->createUser([
        'first_name' => 'Mario',
        'last_name' => 'Rossi',
        'email' => 'mario.rossi@example.com',
    ]);
    $this->createUser();
    $this->createUser();

    $users = User::search('mario')->get();

    expect($users)->toHaveCount(1);
});

it('should order results with match weight', function () {
    $this->createUser([
        'first_name' => 'Mario',
        'last_name' => 'Rossi',
        'email' => 'mario.rossi@example.com',
    ]);
    $this->createUser([
        'first_name' => 'Giuseppe',
        'last_name' => 'Rossi',
        'email' => 'giuseppe.rossi@example.com',
    ]);
    $this->createUser();

    $users = User::search('mario rossi')->get();
    $userEmails = $users->pluck('email')->toArray();

    expect($userEmails)->toEqual(['mario.rossi@example.com', 'giuseppe.rossi@example.com']);
});

it('should order results with attribute weight', function () {
    $this->createUser([
        'first_name' => 'Mario',
    ]);
    $this->createUser([
        'email' => 'mario.rossi@example.com',
    ]);
    $this->createUser();

    $users = User::search('mario')->get();
    $userEmails = $users->pluck('email')->toArray();

    expect($userEmails)->toEqual(['mario.rossi@example.com', 'name.surname@example.com']);
});

it('should apply search to relation attributes', function () {
    $team = $this->createTeam(['name' => 'Test team']);
    $user = $this->createUser(['team_id' => $team->id]);

    $users = User::search('test team')->get();
    $userIds = $users->pluck('id')->toArray();

    expect($userIds)->toEqual([$user->id]);
});

it('should apply search to models with string id', function () {
    $this->createTeam(['name' => 'Wayne Enterprises']);
    $this->createTeam(['name' => 'Diabolik Inc']);
    $this->createTeam(['name' => 'Dunder Mifflin Inc']);

    $teams = Team::search('Dunder')->get();
    $teamNames = $teams->pluck('name')->toArray();

    expect($teamNames)->toEqual(['Dunder Mifflin Inc']);

    $teams = Team::search('Inc')->get();
    $teamNames = $teams->pluck('name')->toArray();

    expect($teamNames)->toEqual(['Diabolik Inc', 'Dunder Mifflin Inc']);
});

it('should not order by search weight when flag is set', function () {
    $this->createUser([
        'first_name' => 'Mario',
        'last_name' => 'Rossi',
        'email' => 'mario.rossi@example.com',
    ]);
    $this->createUser([
        'first_name' => 'Giuseppe',
        'last_name' => 'Rossi',
        'email' => 'giuseppe.rossi@example.com',
    ]);
    $this->createUser();

    $users = User::search('giuseppe rossi', false, false)->get();
    $userEmails = $users->pluck('email')->toArray();

    expect($userEmails)->toEqual(['mario.rossi@example.com', 'giuseppe.rossi@example.com']);
});
