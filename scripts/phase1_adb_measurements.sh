#!/bin/bash
# Phase 1 ADB Measurement Scripts
# Purpose: Collect CPU, RAM, battery metrics during voice testing
# Usage: Run these scripts from computer with ADB connected

set -e

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
TEST_PACKAGE="ir.callbell.voicetest"
TEST_DURATION_SEC=60
OUTPUT_DIR="./phase1_measurements_$(date +%Y%m%d_%H%M%S)"

mkdir -p "$OUTPUT_DIR"

echo -e "${GREEN}Phase 1 Voice Test — ADB Measurement Suite${NC}"
echo "Output directory: $OUTPUT_DIR"
echo ""

# ============================================================================
# Function: Check ADB connection
# ============================================================================
check_adb_connection() {
    echo -e "${YELLOW}Checking ADB connection...${NC}"
    if ! adb devices | grep -q "device"; then
        echo -e "${RED}No ADB devices found. Ensure USB debugging is enabled.${NC}"
        exit 1
    fi
    echo -e "${GREEN}✓ Device connected${NC}"
    echo ""
}

# ============================================================================
# Function: Collect CPU metrics (top command)
# ============================================================================
collect_cpu_top() {
    local output_file="$OUTPUT_DIR/cpu_top_snapshot.txt"
    echo -e "${YELLOW}Collecting CPU metrics (top)...${NC}"
    echo "Single snapshot from 'top' command:" > "$output_file"
    adb shell top -n 1 | grep -E "PID|voicetest|%CPU" >> "$output_file" 2>/dev/null || true
    echo "✓ Saved to: $output_file"
    cat "$output_file"
    echo ""
}

# ============================================================================
# Function: Monitor CPU continuously
# ============================================================================
monitor_cpu_continuous() {
    local duration=$1
    local interval=2
    local output_file="$OUTPUT_DIR/cpu_continuous_${duration}s.txt"
    local samples=$((duration / interval))

    echo -e "${YELLOW}Monitoring CPU for ${duration}s (interval: ${interval}s)...${NC}"
    echo "Timestamp,PID,User,CPU%,Mem(MB),Command" > "$output_file"

    for i in $(seq 1 "$samples"); do
        local timestamp=$(date "+%H:%M:%S")
        # Try pidstat (preferred), fall back to top
        if adb shell command -v pidstat &>/dev/null; then
            adb shell pidstat -p "$(adb shell pidof $TEST_PACKAGE)" 1 1 2>/dev/null | \
                tail -1 | awk -v ts="$timestamp" '{print ts "," $2 "," $1 "," $4 "," $6 "," $NF}' >> "$output_file"
        else
            adb shell top -n 1 -p "$(adb shell pidof $TEST_PACKAGE)" 2>/dev/null | \
                tail -1 | awk -v ts="$timestamp" '{print ts "," $1 "," $2 "," $9 "," $5 "," $NF}' >> "$output_file"
        fi
        sleep "$interval"
    done

    echo -e "${GREEN}✓ Saved to: $output_file${NC}"
    cat "$output_file"
    echo ""
}

# ============================================================================
# Function: Collect RAM metrics
# ============================================================================
collect_ram_snapshot() {
    local output_file="$OUTPUT_DIR/ram_snapshot.txt"
    echo -e "${YELLOW}Collecting RAM metrics...${NC}"
    adb shell dumpsys meminfo "$TEST_PACKAGE" > "$output_file"
    echo -e "${GREEN}✓ Saved to: $output_file${NC}"

    # Extract key fields
    echo "Key RAM metrics:"
    grep -E "TOTAL|Native Heap|Java Heap|Graphics|Stack" "$output_file" | head -10
    echo ""
}

# ============================================================================
# Function: Monitor RAM continuously
# ============================================================================
monitor_ram_continuous() {
    local duration=$1
    local interval=5
    local output_file="$OUTPUT_DIR/ram_continuous_${duration}s.txt"
    local samples=$((duration / interval))

    echo -e "${YELLOW}Monitoring RAM for ${duration}s (interval: ${interval}s)...${NC}"
    echo "Timestamp,TOTAL(MB),NativeHeap(MB),JavaHeap(MB)" > "$output_file"

    for i in $(seq 1 "$samples"); do
        local timestamp=$(date "+%H:%M:%S")
        adb shell dumpsys meminfo "$TEST_PACKAGE" | \
            grep "TOTAL" | head -1 | awk -v ts="$timestamp" '{print ts "," $2 "," $3 "," $4}' >> "$output_file"
        sleep "$interval"
    done

    echo -e "${GREEN}✓ Saved to: $output_file${NC}"
    cat "$output_file"
    echo ""
}

# ============================================================================
# Function: Battery snapshot
# ============================================================================
collect_battery_snapshot() {
    local output_file="$OUTPUT_DIR/battery_snapshot.txt"
    echo -e "${YELLOW}Collecting battery status...${NC}"
    adb shell dumpsys battery | grep -E "level|temperature|voltage|health|status" > "$output_file"
    echo -e "${GREEN}✓ Saved to: $output_file${NC}"
    cat "$output_file"
    echo ""
}

# ============================================================================
# Function: Monitor battery drain over time
# ============================================================================
monitor_battery_continuous() {
    local duration=$1
    local interval=10
    local output_file="$OUTPUT_DIR/battery_continuous_${duration}s.txt"

    echo -e "${YELLOW}Monitoring battery drain for ${duration}s (interval: ${interval}s)...${NC}"
    echo "Timestamp,Level(%),Temp(C),Voltage(mV)" > "$output_file"

    local end_time=$(($(date +%s) + duration))

    while [ "$(date +%s)" -lt "$end_time" ]; do
        local timestamp=$(date "+%H:%M:%S")
        adb shell dumpsys battery | grep -E "level|temperature|voltage" | \
            awk -v ts="$timestamp" 'NR==1{l=$2} NR==2{t=$2} NR==3{v=$2} END{print ts "," l "," t "," v}' >> "$output_file"
        sleep "$interval"
    done

    echo -e "${GREEN}✓ Saved to: $output_file${NC}"

    # Calculate drain
    local level_before=$(head -2 "$output_file" | tail -1 | cut -d',' -f2)
    local level_after=$(tail -1 "$output_file" | cut -d',' -f2)
    local drain=$((level_before - level_after))
    local drain_per_min=$(echo "scale=2; $drain * 60 / $duration" | bc)

    echo "Battery drain: ${drain}% over ${duration}s = ${drain_per_min}% per minute"
    cat "$output_file"
    echo ""
}

# ============================================================================
# Function: Pull metrics CSV from device
# ============================================================================
pull_test_metrics() {
    echo -e "${YELLOW}Pulling test metrics from device...${NC}"

    # Find latest metrics file
    local remote_file=$(adb shell find /sdcard/Android/data/ir.callbell.voicetest/files/ -name "voicetest_metrics_*.csv" -printf '%T@ %p\n' 2>/dev/null | sort -rn | head -1 | cut -d' ' -f2-)

    if [ -z "$remote_file" ]; then
        echo -e "${RED}No metrics file found on device${NC}"
        return 1
    fi

    local local_file="$OUTPUT_DIR/voicetest_metrics.csv"
    adb pull "$remote_file" "$local_file"

    echo -e "${GREEN}✓ Saved to: $local_file${NC}"
    echo "Preview (first 20 lines):"
    head -20 "$local_file"
    echo ""
}

# ============================================================================
# Function: Generate report
# ============================================================================
generate_report() {
    local report_file="$OUTPUT_DIR/phase1_measurement_report.txt"

    echo "=" > "$report_file"
    echo "PHASE 1 VOICE TEST — MEASUREMENT REPORT" >> "$report_file"
    echo "=" >> "$report_file"
    echo "Generated: $(date)" >> "$report_file"
    echo "" >> "$report_file"

    echo "Files collected:" >> "$report_file"
    ls -lh "$OUTPUT_DIR" | grep -v "^d" | awk '{print "  " $9 " (" $5 ")"}' >> "$report_file"
    echo "" >> "$report_file"

    echo -e "${GREEN}Report generated: $report_file${NC}"
}

# ============================================================================
# Main Menu
# ============================================================================
show_menu() {
    echo "Select measurement option:"
    echo "1) CPU snapshot (single)"
    echo "2) CPU continuous monitoring (60s)"
    echo "3) RAM snapshot"
    echo "4) RAM continuous monitoring (60s)"
    echo "5) Battery snapshot"
    echo "6) Battery continuous (60s)"
    echo "7) Pull test metrics from device"
    echo "8) Full test suite (all of above, 60s)"
    echo "9) Exit"
    echo ""
}

# ============================================================================
# Main Script
# ============================================================================

check_adb_connection

if [ $# -eq 0 ]; then
    # Interactive mode
    while true; do
        show_menu
        read -p "Enter choice [1-9]: " choice

        case $choice in
            1) collect_cpu_top ;;
            2) monitor_cpu_continuous $TEST_DURATION_SEC ;;
            3) collect_ram_snapshot ;;
            4) monitor_ram_continuous $TEST_DURATION_SEC ;;
            5) collect_battery_snapshot ;;
            6) monitor_battery_continuous $TEST_DURATION_SEC ;;
            7) pull_test_metrics ;;
            8)
                echo -e "${YELLOW}Running full test suite...${NC}"
                collect_cpu_top
                monitor_cpu_continuous $TEST_DURATION_SEC
                collect_ram_snapshot
                monitor_ram_continuous $TEST_DURATION_SEC
                collect_battery_snapshot
                monitor_battery_continuous $TEST_DURATION_SEC
                pull_test_metrics
                generate_report
                ;;
            9) exit 0 ;;
            *) echo -e "${RED}Invalid choice${NC}" ;;
        esac
    done
else
    # Command-line mode
    case $1 in
        cpu-snap) collect_cpu_top ;;
        cpu-monitor) monitor_cpu_continuous "${2:-60}" ;;
        ram-snap) collect_ram_snapshot ;;
        ram-monitor) monitor_ram_continuous "${2:-60}" ;;
        battery-snap) collect_battery_snapshot ;;
        battery-monitor) monitor_battery_continuous "${2:-60}" ;;
        pull-metrics) pull_test_metrics ;;
        full)
            collect_cpu_top
            monitor_cpu_continuous 60
            collect_ram_snapshot
            monitor_ram_continuous 60
            collect_battery_snapshot
            monitor_battery_continuous 60
            pull_test_metrics
            generate_report
            ;;
        *) echo "Usage: $0 {cpu-snap|cpu-monitor|ram-snap|ram-monitor|battery-snap|battery-monitor|pull-metrics|full} [duration]" ;;
    esac
fi

echo -e "${GREEN}All measurements saved to: $OUTPUT_DIR${NC}"
