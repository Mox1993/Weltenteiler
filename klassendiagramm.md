# Weltenteiler – Klassendiagramm

## 1. Domäne (`src/Domain`)

```mermaid
classDiagram
direction TB

class Game {
  -?int id
  -string name
  -GameStatus status
  -Phase phase
  -?int currentPlayerId
  -int round
  -int reinforcePool
  -bool conqueredThisTurn
  -int cardSetsTraded
  -?int pendingFrom
  -?int pendingTo
  -?int pendingMin
  -?int winnerPlayerId
  -bool hotseat
  +start(...)$ Game
  +fromStorage(...)$ Game
  +reinforce(playerId, territoryId, amount) void
  +tradeCards(playerId, cardNos) int
  +attack(playerId, from, to, diceCount) CombatResult
  +occupy(playerId, extra) void
  +fortify(playerId, from, to, amount) void
  +endPhase(playerId) void
  +reinforcementsFor(playerId) int
  +mustTradeCards(playerId) bool
  +isValidSet(set)$ bool
  +attackTargets(playerId, from) array
  +fortifyTargets(playerId, from) array
  +actingPlayerIdFor(userId) ?int
  +hasPendingConquest() bool
  +changedTerritories() array
  +changedPlayers() array
  +changedCards() array
  +logEntries() array
  +clearChanges() void
}

class Player {
  +int id
  +?int userId
  +string displayName
  +string color
  +int turnOrder
  +bool isAi
  -bool eliminated
  +isEliminated() bool
  +eliminate() void
}

class TerritoryState {
  +int territoryId
  -?int ownerPlayerId
  -int armies
  +isOwnedBy(playerId) bool
  +addArmies(n) void
  +removeArmies(n) void
  +setArmies(n) void
  +transferTo(playerId, armies) void
}

class Card {
  +int cardNo
  +?int territoryId
  +CardSymbol symbol
  -?int ownerPlayerId
  -CardState state
  -int deckPos
  +isJoker() bool
  +giveTo(playerId) void
  +discard() void
  +returnToDeck(deckPos) void
  +label() string
}

class WorldMap {
  -array territories
  -array continents
  -array adjacency
  +territory(id) Territory
  +areNeighbours(a, b) bool
  +neighbours(id) array
  +connected(from, to, passable) bool
  +reachable(from, passable) array
}

class Territory {
  +int id
  +string name
  +int continentId
  +CardSymbol cardSymbol
}

class Continent {
  +int id
  +string name
  +int bonus
  +array territoryIds
}

class Combat {
  -Dice dice
  +resolve(attackerDice, defenderDice) CombatResult
}

class CombatResult {
  +array attackerDice
  +array defenderDice
  +int attackerLosses
  +int defenderLosses
  +int from
  +int to
  +bool conquered
  +inBattle(from, to, conquered) CombatResult
  +toArray() array
}

class Dice {
  <<interface>>
  +roll(count) array
}
class RandomDice
class FixedDice {
  -array queue
  +remaining() int
}

class GameStatus {
  <<enumeration>>
  Lobby
  Running
  Finished
}
class Phase {
  <<enumeration>>
  Reinforce
  Attack
  Fortify
}
class CardState {
  <<enumeration>>
  Deck
  Hand
  Discard
}
class CardSymbol {
  <<enumeration>>
  Infanterie
  Kavallerie
  Artillerie
  Joker
}

class RuleViolation
class RuntimeException

Game "1" *-- "2..6" Player
Game "1" *-- "42" TerritoryState
Game "1" *-- "*" Card
Game "1" o-- "1" WorldMap
Game --> Dice
Game ..> Combat : erzeugt
Game ..> RuleViolation : wirft
Game --> GameStatus
Game --> Phase
WorldMap "1" *-- "*" Territory
WorldMap "1" *-- "*" Continent
TerritoryState ..> Territory : territoryId
Card --> CardSymbol
Card --> CardState
Territory --> CardSymbol
Combat --> Dice
Combat ..> CombatResult : erzeugt
Dice <|.. RandomDice
Dice <|.. FixedDice
RuntimeException <|-- RuleViolation
```

## 2. Schichten: HTTP → Application → Persistence

```mermaid
classDiagram
direction LR

class App {
  +Db db
  +Session session
  +Csrf csrf
  +Request request
  +View view
  +MapRepository maps
  +GameRepository games
  +UserRepository users
  +Dice dice
  +GameAction play
  +LobbyAction lobby
  +redirect(path) never
  +requireLogin() int
  +guardPost(onError, work) mixed
  +send(html) void
  +json(data) never
  +notFound(message) never
}

class Router {
  -array routes
  +get(pattern, handler) void
  +post(pattern, handler) void
  +dispatch(method, path) bool
  +currentPath()$ string
}

class Session {
  +start() void
  +userId() ?int
  +isLoggedIn() bool
  +login(userId, username) void
  +logout() void
  +flash(type, message) void
  +takeFlashes() array
}
class Csrf {
  +token() string
  +field() string
  +check(given) void
}
class Request {
  +post(key, default) string
  +postInt(key, default) int
  +postIntList(key) array
  +postStringList(key) array
}
class View {
  -string dir
  -string basePath
  +render(template, data) string
  +page(template, title, data) string
}

class AuthController {
  +loginForm() void
  +login() never
  +registerForm() void
  +register() never
  +logout() never
}
class LobbyController {
  +index() void
  +create() never
  +join(gameId) never
  +waitingRoom(gameId) void
  +start(gameId) never
}
class GameController {
  +show(gameId) void
  +reinforce(gameId) never
  +trade(gameId) never
  +attack(gameId) never
  +occupy(gameId) never
  +fortify(gameId) never
  +endPhase(gameId) never
  +status(gameId) void
}

class GameAction {
  +withGame(gameId, userId, work) mixed
}
class LobbyAction {
  +create(...) int
  +join(gameId, userId, displayName) void
  +start(gameId, userId) void
}

class Db {
  -mysqli c
  -int transactionDepth
  +connect(cfg)$ Db
  +select(sql, types, params) array
  +selectOne(sql, types, params) ?array
  +execute(sql, types, params) int
  +lastInsertId() int
  +transaction(fn) mixed
}
class GameRepository {
  +find(id, dice) ?Game
  +findForUpdate(id, dice) Game
  +save(game) void
  +createLobby(name, maxPlayers, hotseat) int
  +addSeat(gameId, userId, displayName) int
  +join(gameId, userId, displayName) void
  +startGame(gameId, dice) Game
  +findOpenGames() array
  +findGamesForUser(userId) array
  +recentLog(gameId, limit) array
  +lastChangeToken(gameId) string
}
class MapRepository {
  -?WorldMap cached
  +load() WorldMap
}
class UserRepository {
  +findByName(username) ?array
  +create(username, password) int
  +authenticate(username, password) ?array
}

class Game
class WorldMap
class Dice {
  <<interface>>
}

App *-- Session
App *-- Csrf
App *-- Request
App *-- View
App *-- Db
App *-- MapRepository
App *-- GameRepository
App *-- UserRepository
App *-- GameAction
App *-- LobbyAction
App --> Dice

Csrf --> Session
View --> Session
View --> Csrf

AuthController --> App
LobbyController --> App
GameController --> App
Router ..> AuthController : ruft auf
Router ..> LobbyController : ruft auf
Router ..> GameController : ruft auf

GameAction --> Db
GameAction --> GameRepository
GameAction --> Dice
LobbyAction --> Db
LobbyAction --> GameRepository
LobbyAction --> Dice

GameRepository --> Db
GameRepository --> MapRepository
MapRepository --> Db
UserRepository --> Db

GameRepository ..> Game : lädt / speichert
MapRepository ..> WorldMap : erzeugt
```
