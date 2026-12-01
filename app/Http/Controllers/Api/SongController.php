<?php

namespace App\Http\Controllers\Api;

use \App\Models\Subscription;
use App\Http\Controllers\BaseController;
use App\Http\Resources\Api\PaginateAlbumCollection;
use App\Http\Resources\Api\PaginateArtistCollection;
use App\Http\Resources\Api\PaginatePlayListResource;
use App\Http\Resources\Api\PaginateSongCollection;
use App\Http\Resources\Api\PlayListResource;
use App\Http\Resources\Api\SongResource;
use App\Models\Album;
use App\Models\ArtistFollower;
use App\Models\PlayList;
use App\Models\SearchHistory;
use App\Models\Song;
use App\Models\StreamLog;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserSkip;
use App\Models\UserSubscription;
use App\Traits\UploadAble;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SongController extends BaseController
{
    use UploadAble;

    /**
     * @OA\Post(
     *     path="/api/playlist/create-or-update",
     *     summary="Create or update a playlist",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="playlist_id", type="integer", description="ID of playlist to update (leave empty to create new)"),
     *                 @OA\Property(property="title", type="string", description="Required if creating new playlist"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="cover_image", type="string", format="binary", description="Image file (jpeg, png, jpg, gif, svg) max 10MB")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Playlist created/updated successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function createUpdatePlaylist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'playlist_id' => 'nullable|integer|exists:play_lists,id',
            'title' => 'required_without:playlist_id|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:10000',
        ]);
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), []);
        }

        $playlistId = $request->playlist_id;

        DB::beginTransaction();
        try {
            $playlist = null;
            $message = 'Playlist created successfully';
            $postData = [
                'user_id' => auth()->user()->id,
            ];

            if (!empty($playlistId)) {
                $playlist = PlayList::where('id', $playlistId)
                    ->where('user_id', auth()->user()->id)
                    ->first();

                if (!$playlist) {
                    return $this->responseJson(false, 403, 'Unauthorized or Playlist not found', []);
                }
                $message = 'Playlist updated successfully';
            }

            if ($request->has('title')) {
                $postData['title'] = $request->title;
            }
            if ($request->has('description')) {
                $postData['description'] = $request->description;
            }
            if ($request->has('is_public')) {
                $postData['is_public'] = (bool)$request->is_public;
            } else if (empty($playlistId)) {
                $postData['is_public'] = 0;
            }

            // Handle cover image
            if ($request->hasFile('cover_image')) {
                $image = $request->file('cover_image');
                $fileName = uniqid() . '.' . $image->getClientOriginalExtension();
                $uploaded = $this->uploadOne($image, config('constants.SITE_PLAYLIST_COVER_IMAGE_UPLOAD_PATH'), $fileName, 'public');
                if ($uploaded) {
                    // Delete old cover image if updating
                    if ($playlist && $playlist->cover_image) {
                        $this->deleteOne(config('constants.SITE_PLAYLIST_COVER_IMAGE_UPLOAD_PATH') . '/' . $playlist->cover_image);
                    }
                    $postData['cover_image'] = $uploaded;
                }
            }

            if (!empty($playlistId)) {
                $playlist->update($postData);
            } else {
                $playlist = PlayList::create($postData);
            }

            DB::commit();
            return $this->responseJson(true, 200, $message, $playlist);
        } catch (\Exception $e) {
            DB::rollBack();
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/playlist/my-playlists",
     *     summary="Get my playlists",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="Search keyword for playlist title",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page (default: 15)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Playlists fetched successfully")
     * )
     */
    public function myPlayLists(Request $request)
    {
        try {
            $perPage = $request->per_page ?? 15;
            $playlists = PlayList::where('user_id', auth()->user()->id)
                ->when($request->filled('keyword'), function ($q) use ($request) {
                    $q->where('title', 'like', '%' . $request->keyword . '%');
                })
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);
            return $this->responseJson(true, 200, 'Playlists fetched successfully', new PaginatePlayListResource($playlists));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/playlist/songs-to-add",
     *     summary="Get songs list to add to playlist",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="Search keyword for song title",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page (default: 15)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Songs fetched successfully")
     * )
     */
    public function songsToAdd(Request $request)
    {
        try {
            $perPage = $request->per_page ?? 15;
            $songs = Song::where('status', 1)
                ->when($request->filled('keyword'), function ($q) use ($request) {
                    $q->where('title', 'like', '%' . $request->keyword . '%');
                })
                ->latest()
                ->paginate($perPage);

            return $this->responseJson(true, 200, 'Songs fetched successfully', new PaginateSongCollection($songs));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Post(
     *     path="/api/playlist/add-remove-song",
     *     summary="Add or remove a single song from playlist",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="playlist_id", type="integer"),
     *                 @OA\Property(property="song_id", type="integer"),
     *                 required={"playlist_id", "song_id"}
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Song added/removed successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function songAddRemovePlayList(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'playlist_id' => 'required|integer|exists:play_lists,id',
            'song_id' => 'required|integer|exists:songs,id',
        ]);
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), []);
        }

        DB::beginTransaction();
        try {
            $playlist = PlayList::where('id', $request->playlist_id)
                ->where('user_id', auth()->user()->id)
                ->first();

            if (!$playlist) {
                return $this->responseJson(false, 403, 'Unauthorized or Playlist not found', []);
            }

            $exists = $playlist->songs()->where('song_id', $request->song_id)->exists();

            if ($exists) {
                $playlist->songs()->detach($request->song_id);
                $playlist->decrement('songs_count');
                $message = 'Song removed from playlist successfully';
                $action = 'removed';
            } else {
                $playlist->songs()->attach($request->song_id);
                $playlist->increment('songs_count');
                $message = 'Song added to playlist successfully';
                $action = 'added';
            }

            DB::commit();
            return $this->responseJson(true, 200, $message, ['action' => $action]);
        } catch (\Exception $e) {
            DB::rollBack();
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/playlist/details/{playlistId}",
     *     summary="Get playlist details",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="playlistId",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Playlist details fetched"),
     *     @OA\Response(response=404, description="Playlist not found")
     * )
     */
    public function playListDetails($playlistId, Request $request)
    {
        $resolvedPlaylistId = decryptShareId($playlistId);

        $validator = Validator::make(
            ['playlist_id' => $resolvedPlaylistId],
            [
                'playlist_id' => 'required|integer|exists:play_lists,id',
            ]
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }
        try {
            $perPage = $request->per_page ?? 15;
            $playlist = PlayList::find($resolvedPlaylistId);
            if (!$playlist) {
                return $this->responseJson(false, 404, 'Playlist not found', (object)[]);
            }

            // Paginate songs relationship
            $songs = $playlist->songs()->paginate($perPage);

            // Set songs_paginated attribute on model so resource can conditionally load it
            $playlist->songs_paginated = new PaginateSongCollection($songs);

            return $this->responseJson(true, 200, 'Playlist fetched successfully', new PlayListResource($playlist));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/playlist/delete/{playlistId}",
     *     summary="Delete a playlist",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="playlistId",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Playlist deleted successfully"),
     *     @OA\Response(response=404, description="Playlist not found")
     * )
     */
    public function deletePlaylist($playlistId)
    {
        $validator = Validator::make(
            ['playlist_id' => $playlistId],
            [
                'playlist_id' => 'required|integer|exists:play_lists,id',
            ]
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }

        DB::beginTransaction();
        try {
            $playlist = PlayList::where('id', $playlistId)
                ->where('user_id', auth()->user()->id)
                ->first();

            if (!$playlist) {
                return $this->responseJson(false, 403, 'Unauthorized or Playlist not found', (object)[]);
            }

            // Delete cover image if it exists
            if ($playlist->cover_image) {
                $this->deleteOne(config('constants.SITE_PLAYLIST_COVER_IMAGE_UPLOAD_PATH') . '/' . $playlist->cover_image);
            }

            // Detach pivot records (although ON DELETE CASCADE is set, this is safe/clean)
            $playlist->songs()->detach();

            // Delete playlist itself
            $playlist->delete();

            DB::commit();
            return $this->responseJson(true, 200, 'Playlist deleted successfully', (object)[]);
        } catch (\Exception $e) {
            DB::rollBack();
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Post(
     *     path="/api/playlist/bulk-add-remove-song",
     *     summary="Bulk add or remove songs from a playlist",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(property="playlist_id", type="integer"),
     *                 @OA\Property(
     *                     property="song_ids",
     *                     type="array",
     *                     @OA\Items(type="integer")
     *                 ),
     *                 @OA\Property(property="action", type="string", enum={"add", "remove"}),
     *                 required={"playlist_id", "song_ids", "action"}
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Songs added/removed successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function bulkSongAddRemovePlayList(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'playlist_id' => 'required|integer|exists:play_lists,id',
            'song_ids' => 'required|array',
            'song_ids.*' => 'integer|exists:songs,id',
            'action' => 'required|string|in:add,remove',
        ]);
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }

        DB::beginTransaction();
        try {
            $playlist = PlayList::where('id', $request->playlist_id)
                ->where('user_id', auth()->user()->id)
                ->first();

            if (!$playlist) {
                return $this->responseJson(false, 403, 'Unauthorized or Playlist not found', (object)[]);
            }

            $songIds = array_unique($request->song_ids);

            if ($request->action === 'add') {
                // Find songs already in the playlist to avoid unique constraint violations
                $existingSongIds = $playlist->songs()->whereIn('song_id', $songIds)->pluck('songs.id')->toArray();
                $newSongIds = array_diff($songIds, $existingSongIds);

                if (!empty($newSongIds)) {
                    $playlist->songs()->attach($newSongIds);
                    $playlist->increment('songs_count', count($newSongIds));
                }
                $message = 'Songs added to playlist successfully';
            } else {
                // Find songs actually in the playlist before detaching to decrement songs_count accurately
                $existingSongIds = $playlist->songs()->whereIn('song_id', $songIds)->pluck('songs.id')->toArray();
                $songsToDetach = array_intersect($songIds, $existingSongIds);

                if (!empty($songsToDetach)) {
                    $playlist->songs()->detach($songsToDetach);
                    $playlist->decrement('songs_count', count($songsToDetach));
                }
                $message = 'Songs removed from playlist successfully';
            }

            DB::commit();
            return $this->responseJson(true, 200, $message, (object)[]);
        } catch (\Exception $e) {
            DB::rollBack();
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Post(
     *     path="/api/search",
     *     summary="Search songs by keywords",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="keywords", type="string"),
     *                 @OA\Property(property="type", type="string", description="Type of search (song, album, artist, playlist). Defaults to song if absent or invalid."),
     *                 @OA\Property(property="per_page", type="integer", description="Number of items per page (default: 15)"),
     *                 @OA\Property(property="page", type="integer", description="Page number for pagination (default: 1)"),
     *                 required={"keywords"}
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Search results fetched"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function searchSongs(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keywords' => 'required|string',
            'type' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }

        try {
            $keywords = $request->keywords;
            $type = $request->type;

            $validTypes = ['song', 'album', 'artist', 'playlist'];
            if (!in_array($type, $validTypes)) {
                $type = 'song';
            }

            // Log search history
            SearchHistory::create([
                'user_id' => auth()->check() ? auth()->id() : null,
                'keyword' => trim($keywords),
            ]);

            $perPage = $request->per_page ?? 15;
            $data = [];

            // Search Songs
            if ($type === 'song') {
                $songs = Song::where(function ($q) use ($keywords) {
                    $q->where('title', 'like', "%{$keywords}%")
                        ->orWhere('artist_name', 'like', "%{$keywords}%")
                        ->orWhere('description', 'like', "%{$keywords}%");
                })
                    ->where('status', 1)
                    ->with(['artist', 'album', 'genre'])
                    ->paginate($perPage);
                $data['songs'] = new PaginateSongCollection($songs);
            }

            // Search Albums
            if ($type === 'album') {
                $albums = Album::where(function ($q) use ($keywords) {
                    $q->where('title', 'like', "%{$keywords}%")
                        ->orWhereHas('songs', function ($sq) use ($keywords) {
                            $sq->where('title', 'like', "%{$keywords}%")
                                ->orWhere('artist_name', 'like', "%{$keywords}%");
                        });
                })
                    ->where('status', 1)
                    ->with('user')
                    ->paginate($perPage);
                $data['albums'] = new PaginateAlbumCollection($albums);
            }

            // Search Artists
            if ($type === 'artist') {
                $artists = User::where(function ($q) use ($keywords) {
                    $q->where('name', 'like', "%{$keywords}%");
                    // ->orWhereHas('songs', function ($sq) use ($keywords) {
                    //     $sq->where('title', 'like', "%{$keywords}%");
                    // });
                })
                    ->whereHas('profile') // Profile usually means artist in this app
                    ->paginate($perPage);
                $data['artists'] = new PaginateArtistCollection($artists);
            }

            // Search Public Playlists
            if ($type === 'playlist') {
                $playlists = PlayList::where('is_public', 1)
                    ->where(function ($q) use ($keywords) {
                        $q->where('title', 'like', "%{$keywords}%")
                            ->orWhereHas('songs', function ($sq) use ($keywords) {
                                $sq->where('title', 'like', "%{$keywords}%")
                                    ->orWhere('artist_name', 'like', "%{$keywords}%");
                            });
                    })
                    ->with('user')
                    ->paginate($perPage);
                $data['playlists'] = new PaginatePlayListResource($playlists);
            }

            return $this->responseJson(true, 200, 'Search results fetched successfully', $data);
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/trending-search-items",
     *     summary="Get trending search keywords",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(response=200, description="Trending searches fetched")
     * )
     */
    public function trendingSearches()
    {
        try {
            // Get trending keywords from actual search history
            $trendingKeywords = SearchHistory::select('keyword', DB::raw('COUNT(*) as total_searches'))
                ->groupBy('keyword')
                ->orderByDesc('total_searches')
                ->limit(5)
                ->pluck('keyword');

            // Fallback if no searches exist yet
            if ($trendingKeywords->isEmpty()) {
                $trendingKeywords = collect(['The Weeknd', 'Coldplay', 'Arijit Singh', 'Imagine Dragons', 'Diljit Dosanjh']);
            }

            return $this->responseJson(true, 200, 'Trending searches fetched successfully', $trendingKeywords);
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/biggest-hits",
     *     summary="Get biggest hits songs",
     *     tags={"Song"},
     *     @OA\Response(response=200, description="Biggest hits fetched")
     * )
     */
    public function biggestHits(Request $request)
    {
        try {
            $query = StreamLog::select('song_id', DB::raw('count(*) as stream_count'))
                ->groupBy('song_id')
                ->orderByDesc('stream_count');

            $isEmpty = false;

            if ($request->has('dashboard')) {
                $biggestHitsSongs = $query->take(3)->get()->pluck('song')->filter();
                $isEmpty = $biggestHitsSongs->isEmpty();
            } else {
                /** @var \Illuminate\Pagination\LengthAwarePaginator $biggestHitsSongs */
                $biggestHitsSongs = $query->paginate(10);
                $isEmpty = $biggestHitsSongs->isEmpty();
                if (!$isEmpty) {
                    $biggestHitsSongs->through(function ($history) {
                        return $history->song;
                    });
                }
            }

            if ($isEmpty) {
                $artistIds = [];
                if (auth('api')->check() || auth()->check()) {
                    $userId = auth()->id();
                    $followedArtistIds = ArtistFollower::where('user_id', $userId)->pluck('artist_id')->toArray();
                    $chosenArtistIds = UserPreference::where('user_id', $userId)->pluck('artist_id')->toArray();
                    $artistIds = array_unique(array_merge($followedArtistIds, $chosenArtistIds));
                }

                $fallbackQuery = Song::where('status', 1);
                if (!empty($artistIds)) {
                    $fallbackQuery->whereIn('user_id', $artistIds);
                }

                $seed = $request->seed;
                if ($seed) {
                    $seedInt = is_numeric($seed) ? (int)$seed : crc32($seed);
                    $fallbackQuery->inRandomOrder($seedInt);
                } else {
                    $fallbackQuery->inRandomOrder();
                }

                if ($request->has('dashboard')) {
                    $biggestHitsSongs = $fallbackQuery->take(3)->get();
                } else {
                    $biggestHitsSongs = $fallbackQuery->paginate(10);
                }
            }

            return $this->responseJson(true, 200, 'Biggest hits fetched successfully', $request->has('dashboard')
                ? SongResource::collection($biggestHitsSongs)
                : new PaginateSongCollection($biggestHitsSongs));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/recommend-songs",
     *     summary="Get recommended songs",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="playlist_id",
     *         in="query",
     *         description="Optional playlist ID to exclude its songs",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Recommended songs fetched")
     * )
     */
    public function recomendateSongs(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'playlist_id' => 'nullable|integer|exists:play_lists,id',
            ]);
            if ($validator->fails()) {
                return $this->responseJson(false, 422, $validator->errors()->first(), []);
            }
            $playlistId = $request->playlist_id;
            $excludedSongIds = [];

            if ($playlistId) {
                $playlist = PlayList::find($playlistId);
                if ($playlist) {
                    $excludedSongIds = $playlist->songs()->pluck('songs.id')->toArray();
                }
            }

            $query = Song::where('status', 1);

            if (auth('api')->check()) {
                $userId = auth('api')->id();
                $followedArtistIds = ArtistFollower::where('user_id', $userId)->pluck('artist_id')->toArray();
                $chosenArtistIds = UserPreference::where('user_id', $userId)->pluck('artist_id')->toArray();

                // Get artists of the songs the user has liked
                $likedSongIds = DB::table('song_likes')->where('user_id', $userId)->pluck('song_id');
                $likedSongArtistIds = Song::whereIn('id', $likedSongIds)->pluck('user_id')->toArray();

                $artistIds = array_unique(array_merge($followedArtistIds, $chosenArtistIds, $likedSongArtistIds));

                if (!empty($artistIds)) {
                    $artistIdsStr = implode(',', $artistIds);
                    $query->orderByRaw("user_id IN ($artistIdsStr) DESC");
                }
            }

            if (!empty($excludedSongIds)) {
                $query->whereNotIn('id', $excludedSongIds);
            }

            $seed = $request->seed;
            if ($seed) {
                $seedInt = is_numeric($seed) ? (int)$seed : crc32($seed);
                $query->inRandomOrder($seedInt);
            } else {
                $query->inRandomOrder();
            }
            $recommendedSongs = $query->paginate($request->per_page ?? 15);

            return $this->responseJson(true, 200, 'Recommended songs fetched successfully', new PaginateSongCollection($recommendedSongs));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/radio/artist/{artistId}",
     *     summary="Get artist radio songs",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="artistId",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Artist radio fetched")
     * )
     */
    public function artistRadio($artistId, Request $request)
    {
        $validator = Validator::make(
            ['artist_id' => $artistId],
            ['artist_id' => 'required|exists:users,id']
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }

        try {
            // Find the artist's most common genre from their songs
            $genreId = Song::where('user_id', $artistId)
                ->where('status', 1)
                ->select('genre_id', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
                ->groupBy('genre_id')
                ->orderByDesc('total')
                ->first()?->genre_id;

            $perPage = $request->per_page ?? 15;

            // Build the query: mix of songs from this artist, and songs from the same genre
            $query = Song::where('status', 1)
                ->where(function ($q) use ($artistId, $genreId) {
                    $q->where('user_id', $artistId);
                    if ($genreId) {
                        $q->orWhere('genre_id', $genreId);
                    }
                });

            $seed = $request->seed;
            if ($seed) {
                $seedInt = is_numeric($seed) ? (int)$seed : crc32($seed);
                $query->inRandomOrder($seedInt);
            } else {
                $query->inRandomOrder();
            }

            $radioSongs = $query->paginate($perPage);

            return $this->responseJson(
                true,
                200,
                'Artist radio fetched successfully',
                new PaginateSongCollection($radioSongs)
            );
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/song/skip",
     *     summary="Skip a song",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(response=200, description="Song skipped successfully"),
     *     @OA\Response(response=403, description="Maximum skip limit reached"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function skipSong(Request $request)
    {
        try {
            $userId = auth()->user()->id;

            // Check current subscription
            $userSubscription = UserSubscription::with('subscription')
                ->where('user_id', $userId)
                ->where('status', 1)
                ->latest()
                ->first();

            $activeSubscription = $userSubscription ? $userSubscription->subscription : null;

            // If no active subscription, get the default free plan
            if (!$activeSubscription) {
                $activeSubscription = Subscription::where('is_default', 1)
                    ->where('available_for', 1)
                    ->first();
            }

            $maxSkips = $activeSubscription ? $activeSubscription->max_song_skips : null;

            // If maxSkips is not null (has a limit), check if they exceeded it for today
            if (!is_null($maxSkips)) {
                $skipsToday = UserSkip::where('user_id', $userId)
                    ->whereDate('created_at', Carbon::today())
                    ->count();

                if ($skipsToday >= $maxSkips) {
                    return $this->responseJson(true, 200, "Maximum allowed skips reached.", ['is_skipped' => false]);
                }
            }

            // Log the skip
            UserSkip::create([
                'user_id' => $userId,
            ]);

            return $this->responseJson(true, 200, 'Song skipped', ['is_skipped' => true]);
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/song/details/{id}",
     *     summary="Get song details",
     *     tags={"Song"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the song",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Song details fetched successfully"),
     *     @OA\Response(response=404, description="Song not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function songDetails($id)
    {
        $resolvedSongId = decryptShareId($id);

        $validator = Validator::make(
            ['id' => $resolvedSongId],
            ['id' => 'required|integer|exists:songs,id']
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), (object)[]);
        }

        try {
            $song = Song::with(['artist', 'album', 'genre', 'streamLogs'])
                ->where('status', 1)
                ->find($resolvedSongId);

            if (!$song) {
                return $this->responseJson(false, 404, 'Song not found', (object)[]);
            }

            return $this->responseJson(true, 200, 'Song details fetched successfully', new SongResource($song));
        } catch (\Exception $e) {
            logger($e->getMessage() . '--' . $e->getLine() . '--' . $e->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', (object)[]);
        }
    }
}
