<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\Api\PaginateSongCollection;
use App\Models\Album;
use App\Models\Genre;
use App\Models\Song;
use App\Models\StreamLog;
use App\Models\PlayHistory;
use Illuminate\Http\Request;
use App\Http\Controllers\BaseController;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\Api\MasterResource;
use App\Http\Resources\Api\PaginateMasterCollection;


class MasterController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/api/albums",
     *     summary="Get all albums",
     *     tags={"Master"},
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="Search keyword for album title",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="genre_id",
     *         in="query",
     *         description="Filter by genre ID",
     *         required=false,
     *         @OA\Schema(type="integer")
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
     *     @OA\Response(response=200, description="Albums fetched successfully")
     * )
     */
    public function albums(Request $request)
    {
        try {
            $perPage = $request->per_page ?? 15;
            $query = Album::where('status', 1);
            // Filter by genre_id if provided
            if ($request->filled('genre_id')) $query->where('genre_id', $request->genre_id);
            if ($request->filled('keyword')) $query->where('title', 'like', '%' . $request->keyword . '%');
            $albums = $query->latest()->paginate($perPage);
            return $this->responseJson(true, 200, 'Albums fetched successfully', new PaginateMasterCollection($albums));
        } catch (\Throwable $th) {
            logger($th->getMessage() . '--' . $th->getLine() . '--' . $th->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/genres",
     *     summary="Get all genres",
     *     tags={"Master"},
     *     @OA\Response(response=200, description="Genres fetched successfully")
     * )
     */
    public function genres()
    {
        try {
            $genres = Genre::where('is_active', 1)->latest()->get();
            return $this->responseJson(true, 200, 'Genres fetched successfully', MasterResource::collection($genres));
        } catch (\Throwable $th) {
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Post(
     *     path="/api/song/increase-play-count/{id}",
     *     summary="Increase song play count",
     *     tags={"Master"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Count increased successfully")
     * )
     */
    public function songsCountIncrease($id)
    {
        $validator = Validator::make(
            ['id' => $id],
            [
                'id' => 'required|exists:songs,id',
            ]
        );

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }
        increaseSongPlayCount($id, auth()->id());
        return response()->json(['success' => true]);
    }
    /**
     * @OA\Post(
     *     path="/api/song/add-play-history/{id}",
     *     summary="Add song to play history",
     *     tags={"Master"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Added to play history")
     * )
     */
    public function songsPlayed($id)
    {
        $validator = Validator::make(
            ['id' => $id],
            [
                'id' => 'required|exists:songs,id',
            ]
        );

        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), []);
        }
        try {
            $song = Song::find($id);
            if ($song) {
                logAudience($song->user_id, $song->album_id, $song->id);
            }

            // Update or create play history
            $history = PlayHistory::where(['user_id' => auth()->user()->id, 'song_id' => $id])->first();
            if ($history) {
                $history->increment('play_count');
                $history->update([
                    'last_played_at' => now(),
                ]);
            } else {
                PlayHistory::create([
                    'user_id' => auth()->user()->id,
                    'song_id' => $id,
                    'play_count' => 1,
                    'last_played_at' => now(),
                ]);
                StreamLog::create([
                    'user_id' => auth()->user()->id,
                    'artist_id' => $song->user_id,
                    'song_id' => $song->id,
                ]);
            }
            return $this->responseJson(true, 200, 'Song played', []);
        } catch (\Throwable $th) {
            logger($th->getMessage() . '--' . $th->getLine() . '--' . $th->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/songs-by-album/{albumId}",
     *     summary="Get songs by album",
     *     tags={"Master"},
     *     @OA\Parameter(
     *         name="albumId",
     *         in="path",
     *         required=true,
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
    public function songsByAlbum($albumId)
    {
        $resolvedAlbumId = decryptShareId($albumId);

        $validator = Validator::make(
            ['album_id' => $resolvedAlbumId],
            [
                'album_id' => 'required|exists:albums,id',
            ]
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), []);
        }
        try {
            $songs = Song::where('album_id', $resolvedAlbumId)
                ->with('artist', 'album', 'genre')
                ->orderByRaw('COALESCE(track_number, 999999) asc')
                ->orderBy('id', 'asc')
                ->paginate(10);
            return $this->responseJson(true, 200, 'Songs fetched successfully', new PaginateSongCollection($songs));
        } catch (\Throwable $th) {
            logger($th->getMessage() . '--' . $th->getLine() . '--' . $th->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/songs-by-genre/{genreId}",
     *     summary="Get songs by genre",
     *     tags={"Master"},
     *     @OA\Parameter(
     *         name="genreId",
     *         in="path",
     *         required=true,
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
    public function songsByGenre($genreId)
    {
        $validator = Validator::make(
            ['genre_id' => $genreId],
            [
                'genre_id' => 'required|exists:genres,id',
            ]
        );
        if ($validator->fails()) {
            return $this->responseJson(false, 422, $validator->errors()->first(), []);
        }
        try {
            $songs = Song::where('genre_id', $genreId)->with('artist', 'album', 'genre')->paginate(10);
            return $this->responseJson(true, 200, 'Songs fetched successfully', new PaginateSongCollection($songs));
        } catch (\Throwable $th) {
            logger($th->getMessage() . '--' . $th->getLine() . '--' . $th->getFile());
            return $this->responseJson(false, 500, 'Something went wrong', []);
        }
    }
}
