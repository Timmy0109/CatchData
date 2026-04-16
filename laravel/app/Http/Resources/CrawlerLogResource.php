<?php

namespace App\Http\Resources;

use App\Enums\CrawlerStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CrawlerLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var CrawlerStatus $status */
        $status = $this->status instanceof CrawlerStatus
            ? $this->status
            : CrawlerStatus::from((int) $this->status);

        return [
            'id'            => $this->id,
            'run_date'      => $this->run_date->toDateString(),
            'raw_table'     => $this->raw_table,
            'keyword'       => $this->keyword,
            'status'        => $status->value,
            'status_label'  => $status->label(),
            'status_color'  => $status->color(),
            'total_rows'    => $this->total_rows,
            'token_used'    => $this->token_used,
            'error_code'    => $this->error_code,
            'error_message' => $this->error_message,
            'created_at'    => $this->created_at->toDateTimeString(),
        ];
    }
}
