#!/bin/bash

# Script to start Horizon queue workers
# This ensures workers are running to process jobs

echo "🚀 Starting Horizon Queue Workers"
echo "=================================="

# Set environment variables for proper database connection
export QUEUE_CONNECTION=database
export DB_CONNECTION=sqlite
export DB_QUEUE_CONNECTION=sqlite

# Change to Laravel directory
cd /home/gerar/code/onlyfansapi/Laravel

echo "📍 Working directory: $(pwd)"
echo "🔧 Environment: QUEUE_CONNECTION=$QUEUE_CONNECTION, DB_CONNECTION=$DB_CONNECTION"

# Function to start a worker
start_worker() {
    local worker_id=$1
    echo "👷 Starting Horizon worker $worker_id..."

    # Start worker in background
    QUEUE_CONNECTION=database DB_CONNECTION=sqlite DB_QUEUE_CONNECTION=sqlite \
    php artisan horizon:work --supervisor=supervisor-1 > /dev/null 2>&1 &

    local pid=$!
    echo "   ✅ Worker $worker_id started (PID: $pid)"
}

# Start multiple workers
echo "🔄 Starting workers..."
start_worker 1
sleep 2
start_worker 2
sleep 2
start_worker 3

echo ""
echo "📊 Worker Status:"
ps aux | grep "horizon:work" | grep -v grep | while read -r line; do
    pid=$(echo "$line" | awk '{print $2}')
    echo "   Worker PID: $pid"
done

echo ""
echo "✅ Workers started successfully!"
echo "💡 Workers will automatically process jobs from the queue"
echo "🔍 Monitor with: php artisan horizon:status"
echo "🛑 Stop workers with: pkill -f 'horizon:work'"
echo ""
