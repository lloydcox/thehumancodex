<?php

namespace App;

use Auth;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Represents a connection between two users.
 *
 * A connection can be pending or accepted. This model provides methods
 * for managing connections, such as checking connection status, fetching
 * connected users, and handling connection requests.
 *
 * @property int $id
 * @property int $user_id The ID of the user who initiated the connection.
 * @property int $connected_user_id The ID of the user who is being connected with.
 * @property bool $accepted Whether the connection has been accepted.
 * @property string $type The type of connection (e.g., 'public').
 * @property \Illuminate\Support\Carbon $dom The date of the connection.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\User $invited The user who was invited to connect.
 * @property-read \App\User $sender The user who sent the connection request.
 * @property-read \App\User $user The connected user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\ConnectionGrouping[] $groups The connection groups.
 */
class Connection extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'connected_user_id', 'accepted', 'type', 'dom'
    ];

    /**
     * Check if the authenticated user is connected with another user.
     *
     * @param \App\User $connectedUser The user to check for a connection with.
     * @return bool True if a connection exists, false otherwise.
     */
    public static function isConnected(User $connectedUser): bool
    {
        $user = Auth::user();

        return self::where(function ($query) use ($connectedUser, $user) {
            $query
                ->where('user_id', $user->id)
                ->where('connected_user_id', $connectedUser->id);
        })->orWhere(function ($query) use ($connectedUser, $user) {
            $query
                ->where('user_id', $connectedUser->id)
                ->where('connected_user_id', $user->id);
        })->exists();
    }

    /**
     * Get the connection model between the authenticated user and another user.
     *
     * @param \App\User $connectedUser The user to find the connection with.
     * @return self|null The Connection model instance, or null if not found.
     */
    public static function connectionWith(User $connectedUser): ?self
    {
        $user = Auth::user();

        return self::where(function ($query) use ($connectedUser, $user) {
            $query
                ->where('user_id', $user->id)
                ->where('connected_user_id', $connectedUser->id);
        })->orWhere(function ($query) use ($connectedUser, $user) {
            $query
                ->where('user_id', $connectedUser->id)
                ->where('connected_user_id', $user->id);
        })->first();
    }

    /**
     * Get all users connected to a given user.
     *
     * This method retrieves both users the given user has invited and
     * users who have accepted the given user's invitations.
     *
     * @param \App\User $user The user whose connections to fetch.
     * @return array An array of connected User objects.
     */
    public static function allConnectedTo(User $user): array
    {
        $invited = self::with('invited')
            ->where('user_id', $user->id)
            ->accepted()
            ->get()
            ->pluck('invited', 'invited.id');

        $accepted = self::with('sender')
            ->where('connected_user_id', $user->id)
            ->accepted()
            ->get()
            ->pluck('sender', 'sender.id');

        $merged = $invited->merge($accepted);
        $index = [];
        foreach ($merged as $i => $connection) {
            $totalConnections = false;
            foreach ($index as $connections) {
                if ($connections->id == $connection->id) {
                    $totalConnections = true;
                }
            }
            if (!$totalConnections) {
                $index[$i] = $connection;
            }
        }
        return $index;
    }

    /**
     * Remove the connection between two users.
     *
     * @param \App\User $user The first user.
     * @param \App\User $targetUser The second user.
     * @return void
     */
    public static function removeConnectionsBetween(User $user, User $targetUser): void
    {
        self::where('connected_user_id', $user->id)->where('user_id', $targetUser->id)->delete();
        self::where('connected_user_id', $targetUser->id)->where('user_id', $user->id)->delete();
    }

    /**
     * Create a new connection request between two users.
     *
     * @param \App\User $user The user initiating the request.
     * @param \App\User $targetUser The user to connect with.
     * @param array $attrs Additional attributes for the connection.
     * @return void
     */
    public static function addConnectionBetween(User $user, User $targetUser, array $attrs = []): void
    {
        self::create(array_merge([
            'user_id' => $user->id,
            'connected_user_id' => $targetUser->id,
            'accepted' => false,
            'dom' => Carbon::now(),
            'type' => 'public'
        ], $attrs));
    }

    /**
     * Get all pending connection requests for a given user.
     *
     * @param \App\User $user The user to fetch requests for.
     * @return \Illuminate\Support\Collection A collection of connection requests.
     */
    public static function allRequestFor(User $user): \Illuminate\Support\Collection
    {
        $requests = collect();

        $connections = self::with('sender')
            ->where('connected_user_id', $user->id)
            ->notAccepted()
            ->get();

        foreach ($connections as $connection) {
            $sender = $connection->sender;
            $requests->push([
                'id' => $connection->id,
                'created_at' => $connection->created_at->format('Y-m-d'),
                'user' => [
                    'url' => route('codex', $sender->username),
                    'first_name' => $sender->first_name,
                    'last_name' => $sender->last_name,
                    'avatar' => $sender->avatar
                ]
            ]);
        }

        return $requests;
    }

    /**
     * Get the user who was invited to connect.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function invited(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'connected_user_id');
    }

    /**
     * Get the user who sent the connection request.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function sender(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /**
     * Get the connected user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_user_id', 'id');
    }

    /**
     * Scope a query to only include accepted connections.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAccepted($query)
    {
        return $query->where('accepted', true);
    }

    /**
     * Scope a query to only include non-accepted connections.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeNotAccepted($query)
    {
        return $query->where('accepted', false);
    }

    /**
     * Get the groups this connection belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function groups(): HasMany
    {
        return $this->hasMany('App\ConnectionGrouping');
    }
}
