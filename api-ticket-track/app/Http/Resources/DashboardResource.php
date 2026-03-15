<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_tickets' => $this['total_tickets'],
            'active_tickets' => $this['active_tickets'],
            'open_tickets' => $this['open_tickets'],
            'resolved_tickets' => $this['resolved_tickets'],
            'avg_resolution_time' => $this['avg_resolution_time'],
            'avg_first_response_time_hours' => $this['avg_first_response_time_hours'],
            'overdue_tickets' => $this['overdue_tickets'],
            'csat_avg' => $this['csat_avg'],
            'csat_total' => $this['csat_total'],
            'status_distribution' => [
                'open' => $this['status_distribution']['open'],
                'onprogress' => $this['status_distribution']['onprogress'],
                'resolved' => $this['status_distribution']['resolved'],
                'rejected' => $this['status_distribution']['rejected'],
            ],
            'unread_notification_count' => $this['unread_notification_count'],
        ];
    }
}
