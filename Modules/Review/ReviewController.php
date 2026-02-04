<?php

namespace Modules\Review;

use Core\Response;
use Modules\Review\ReviewService;

class ReviewController
{
    private $service;

    public function __construct()
    {
        $this->service = new ReviewService();
    }

    public function create()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['booking_id']) || !isset($input['user_id']) || !isset($input['rating'])) {
            Response::error("Missing required fields");
        }
        if (!\Core\Validator::int($input['booking_id']) || !\Core\Validator::int($input['user_id']) || !\Core\Validator::int($input['rating'])) {
            Response::error("Invalid booking_id/user_id/rating", 422);
        }
        $rating = (int)$input['rating'];
        if ($rating < 1 || $rating > 5) {
            Response::error("Invalid rating range", 422);
        }
        if (isset($input['comment']) && !\Core\Validator::string($input['comment'])) {
            Response::error("Invalid comment", 422);
        }

        try {
            $id = $this->service->createReview(
                $input['booking_id'],
                $input['user_id'],
                $input['rating'],
                $input['comment'] ?? ''
            );
            Response::success(['review_id' => $id], "Review created", 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    public function index()
    {
        $limit = $_GET['limit'] ?? 10;
        try {
            $reviews = $this->service->getReviews((int)$limit);
            Response::success($reviews);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}
