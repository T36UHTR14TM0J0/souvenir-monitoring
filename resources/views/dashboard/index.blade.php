@extends('layouts.app')

@section('title', 'Dashboard Monitoring & Forecasting')

@push('styles')
<style>
    /* =========================================================================
       1. EXECUTIVE CARD & KPI SYSTEM (KONSISTEN DENGAN KATALOG & LAPORAN)
       ========================================================================= */
    .card-modern {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        margin-bottom: 0;
    }

    /* Pastikan card di dalam grid row tidak terkena margin-bottom bawaan AdminKit */
    .row > [class*="col-"] > .card-modern,
    .row > [class*="col-"] > .kpi-card-modern {
        margin-bottom: 0 !important;
    }

    .kpi-card-modern {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 16px 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }
    .kpi-card-modern:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.07);
    }

    .kpi-accent-indigo  { border-left: 4px solid #4f46e5; }
    .kpi-accent-danger  { border-left: 4px solid #ef4444; }
    .kpi-accent-success { border-left: 4px solid #10b981; }
    .kpi-accent-info    { border-left: 4px solid #0284c7; }
    .kpi-accent-warning { border-left: 4px solid #f59e0b; }
    .kpi-accent-purple  { border-left: 4px solid #7c3aed; }

    .kpi-top-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }

    .kpi-icon-wrap {
        width: 42px;
        height: 42px;
        border-radius: 0.55rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .kpi-card-modern .kpi-label {
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 4px !important;
        line-height: 1.3;
    }

    .kpi-card-modern .kpi-value {
        font-size: 1.2rem !important;
        font-weight: 800 !important;
        color: #0f172a;
        line-height: 1.2;
        margin-bottom: 0 !important;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
    }

    .kpi-footer-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 10px;
        margin-top: 10px;
        border-top: 1px dashed #e2e8f0;
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 500;
    }

    .kpi-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .kpi-pill-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .kpi-pill-danger  { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .kpi-pill-info    { background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; }
    .kpi-pill-purple  { background: #f3e8ff; color: #7c3aed; border: 1px solid #ddd6fe; }

    /* =========================================================================
       2. UNIFIED TABS & ACTION BUTTONS (UKURAN PRESISI SERAGAM 32PX & COMPACT)
       ========================================================================= */
    .dash-toolbar-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .dash-tabs-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .dash-actions-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .dash-tab-btn,
    .btn-primary-custom,
    .btn-secondary-custom,
    .btn-filter-custom,
    .btn-reset-custom {
        height: 32px !important;
        min-height: 32px !important;
        padding: 0 12px !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        border-radius: 0.375rem !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        white-space: nowrap !important;
        text-decoration: none !important;
        line-height: 1 !important;
        box-sizing: border-box !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
    }

    .dash-tab-btn {
        background: #f8fafc !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
    }
    .dash-tab-btn:hover {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #94a3b8 !important;
        transform: translateY(-1px);
    }
    .dash-tab-btn.active {
        background: linear-gradient(135deg, #26476f 0%, #1a304d 100%) !important;
        color: #ffffff !important;
        border-color: #1a304d !important;
        box-shadow: 0 2px 4px rgba(38, 71, 111, 0.22) !important;
    }

    .btn-primary-custom {
        background: linear-gradient(135deg, #26476f 0%, #1a304d 100%) !important;
        border: 1px solid #1a304d !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(38, 71, 111, 0.2) !important;
    }
    .btn-primary-custom:hover {
        background: linear-gradient(135deg, #1f3a5c 0%, #14243b 100%) !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    .btn-secondary-custom {
        background: linear-gradient(135deg, #64748b 0%, #475569 100%) !important;
        border: 1px solid #475569 !important;
        color: #ffffff !important;
    }
    .btn-secondary-custom:hover {
        background: linear-gradient(135deg, #475569 0%, #334155 100%) !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    .btn-filter-custom {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
        border: 1px solid #3730a3 !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(79, 70, 229, 0.2) !important;
    }
    .btn-filter-custom:hover {
        background: linear-gradient(135deg, #4338ca 0%, #312e81 100%) !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    .btn-reset-custom {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
        border: 1px solid #dc2626 !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(239, 68, 68, 0.2) !important;
    }
    .btn-reset-custom:hover {
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%) !important;
        color: #ffffff !important;
        transform: translateY(-1px);
    }

    /* Segmented Mode Buttons di Header Grafik */
    .chart-mode-group {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 3px;
        background: #f1f5f9;
        padding: 2px;
        border-radius: 0.45rem;
        border: 1px solid #e2e8f0;
    }
    .chart-mode-btn {
        height: 26px !important;
        padding: 0 9px !important;
        font-size: 0.72rem !important;
        font-weight: 600 !important;
        border-radius: 0.35rem !important;
        border: 1px solid transparent !important;
        background: transparent !important;
        color: #475569 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
        white-space: nowrap !important;
    }
    .chart-mode-btn:hover {
        color: #0f172a !important;
        background: rgba(255, 255, 255, 0.6) !important;
    }
    .chart-mode-btn.active {
        background: #ffffff !important;
        color: #26476f !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
    }

    /* =========================================================================
       3. CARD HEADER, METRIC STRIP & FILTER CHIPS
       ========================================================================= */
    .dash-main-filter-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.45rem;
        padding: 8px 12px;
        margin-top: 10px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .dash-filter-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .dash-filter-label {
        font-size: 0.74rem;
        font-weight: 700;
        color: #334155;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .dash-filter-select {
        height: 30px !important;
        min-height: 30px !important;
        font-size: 0.75rem !important;
        border-color: #cbd5e1 !important;
        border-radius: 0.35rem !important;
        background-color: #ffffff !important;
        color: #1e293b !important;
        padding: 0 1.6rem 0 0.6rem !important;
        width: auto !important;
        display: inline-block !important;
        flex: 0 0 auto !important;
    }
    .dash-filter-input {
        height: 30px !important;
        min-height: 30px !important;
        font-size: 0.75rem !important;
        border-color: #cbd5e1 !important;
        border-radius: 0.35rem !important;
        background-color: #ffffff !important;
        color: #1e293b !important;
        padding: 0 0.5rem !important;
        width: auto !important;
        display: inline-block !important;
        flex: 0 0 auto !important;
    }
    .custom-month-picker {
        position: relative;
        display: inline-block;
    }
    .month-picker-trigger {
        height: 32px;
        min-width: 155px;
        padding: 0 10px;
        font-size: 0.76rem;
        font-weight: 600;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.35rem;
        color: #1e293b;
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .month-picker-trigger:hover,
    .month-picker-trigger.active {
        background: #f8fafc;
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
    }
    .month-picker-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        z-index: 1050;
        width: 220px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
        padding: 8px;
    }
    .month-picker-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
        padding-bottom: 5px;
        border-bottom: 1px solid #f1f5f9;
    }
    .btn-picker-nav {
        background: transparent;
        border: none;
        color: #64748b;
        width: 24px;
        height: 24px;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.7rem;
    }
    .btn-picker-nav:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .month-picker-year {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
    }
    .month-picker-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 4px;
    }
    .btn-month-cell {
        background: #f8fafc;
        border: 1px solid transparent;
        border-radius: 4px;
        padding: 5px 0;
        font-size: 0.72rem;
        font-weight: 600;
        color: #334155;
        text-align: center;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .btn-month-cell:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .btn-month-cell.active {
        background: #2563eb !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    .btn-preset-pill {
        height: 26px;
        padding: 0 9px;
        font-size: 0.69rem;
        font-weight: 600;
        border-radius: 13px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        line-height: 1;
        text-decoration: none;
    }
    .btn-preset-pill:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .btn-preset-pill.active {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(29, 78, 216, 0.1);
    }
    .filter-pill-btn {
        height: 26px;
        padding: 0 9px;
        font-size: 0.69rem;
        font-weight: 600;
        border-radius: 13px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        line-height: 1;
    }
    .filter-pill-btn:hover {
        background: #f8fafc;
        color: #1e293b;
        border-color: #94a3b8;
    }
    .filter-pill-btn.active {
        background: linear-gradient(135deg, #26476f 0%, #1a304d 100%);
        color: #ffffff !important;
        border-color: #1a304d;
        box-shadow: 0 1px 3px rgba(38, 71, 111, 0.2);
    }

    .filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 0.69rem;
        font-weight: 600;
        line-height: 1.2;
    }

    .card-header-clean {
        background: #ffffff;
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .card-header-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .header-icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 0.4rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }

    /* Sub-header Ringkasan Metrik di Atas Canvas Grafik */
    .chart-summary-strip {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .chart-summary-item {
        padding: 8px 16px;
        border-right: 1px solid #e2e8f0;
    }
    .chart-summary-item:last-child {
        border-right: none;
    }
    .chart-summary-label {
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 2px;
    }
    .chart-summary-value {
        font-size: 0.88rem;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .chart-summary-sub {
        font-size: 0.65rem;
        color: #64748b;
        margin-top: 1px;
    }
    @media (max-width: 991.98px) {
        .chart-summary-strip {
            grid-template-columns: repeat(2, 1fr);
        }
        .chart-summary-item:nth-child(2) {
            border-right: none;
        }
        .chart-summary-item:nth-child(1),
        .chart-summary-item:nth-child(2) {
            border-bottom: 1px solid #e2e8f0;
        }
    }
    @media (max-width: 575.98px) {
        .chart-summary-strip {
            grid-template-columns: 1fr;
        }
        .chart-summary-item {
            border-right: none !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .chart-summary-item:last-child {
            border-bottom: none;
        }
    }

    /* Marketplace Card Metrics Grid */
    .mp-metrics-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 10px 12px;
        margin-top: 12px;
    }
    .mp-metric-box {
        min-width: 0;
    }
    .mp-metric-label {
        font-size: 0.66rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 2px;
    }
    .mp-metric-val {
        font-size: 0.8rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* =========================================================================
       4. TABLE NAVY GRADIENT & FREEZE AKSI (PERSIS KATALOG SOUVENIR)
       ========================================================================= */
    .feature-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.45rem;
        padding: 7px 12px;
        margin-bottom: 12px;
    }

    .table-produk {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
    }
    .table-produk thead {
        background: linear-gradient(135deg, #26476f 0%, #1f3a5c 50%, #1a304d 100%);
    }
    .table-produk thead th {
        background-color: transparent !important;
        color: #ffffff !important;
        font-size: 0.69rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: none !important;
        padding: 9px 12px;
        white-space: nowrap;
    }
    .table-produk tbody td {
        padding: 9px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.78rem;
        background-color: #ffffff;
        color: #334155;
    }
    .table-produk tbody tr:hover td {
        background-color: #f8fafc;
    }

    .col-freeze-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        min-width: 90px;
        box-shadow: -4px 0 8px -2px rgba(0, 0, 0, 0.06);
    }
    .table-produk thead th.col-freeze-aksi {
        background: linear-gradient(135deg, #1f3a5c 0%, #1a304d 100%) !important;
        z-index: 6;
    }
    .table-produk tbody td.col-freeze-aksi {
        background-color: #ffffff;
    }
    .table-produk tbody tr:hover td.col-freeze-aksi {
        background-color: #f8fafc;
    }

    .btn-action-icon {
        width: 28px;
        height: 28px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.35rem;
        background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        color: #ffffff !important;
        border: 1px solid #0284c7;
        font-size: 0.75rem;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-action-icon:hover {
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        transform: translateY(-1px);
    }

    .badge-kode {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.725rem;
        font-weight: 700;
        padding: 0.2rem 0.5rem;
        border-radius: 0.375rem;
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
        display: inline-block;
    }

    .modal-dialog .form-control,
    .modal-dialog .form-select {
        height: 38px;
        font-size: 0.8125rem;
        border-radius: 0.45rem;
        border-color: #cbd5e1;
    }
    .modal-dialog .form-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.3rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- 1. HEADER STANDAR KATALOG SOUVENIR --}}
    <x-page-header
        icon="fas fa-chart-pie"
        title="Dashboard Monitoring & Predictive Forecasting"
        subtitle="Ringkasan eksekutif performa 3 Marketplace (Shopee, TikTok Shop, Lazada), Arus Kas & Pengeluaran Toko, serta Proyeksi Bisnis Berbasis Time-Series."
    />

    {{-- 2. FILTER UTAMA DASHBOARD (INPUTAN BERSAMPINGAN: BULAN KIRI, TAHUN KANAN, DEFAULT BULAN BERJALAN) --}}
    @php
        $activeFilterCount = 0;
        if (request()->filled('bulan') && (int) request('bulan') !== now()->month) $activeFilterCount++;
        if (request()->filled('tahun') && (int) request('tahun') !== now()->year) $activeFilterCount++;
        if (request()->filled('horizon') && (int) request('horizon') !== 3) $activeFilterCount++;
    @endphp

    <div class="card card-modern bg-white mb-3">
        <div class="card-body" style="padding: 10px 14px;">
            <form method="GET" action="{{ route('dashboard') }}" id="formMainDashboardFilter" class="m-0">
                <input type="hidden" name="tab" id="activeTabInput" value="{{ $activeTab }}">
                <input type="hidden" name="horizon" id="activeHorizonInput" value="{{ $forecastHorizon }}">

                <div class="dash-filter-controls d-flex align-items-center flex-wrap gap-2">
                    <span class="dash-filter-label" style="font-size: 0.78rem; font-weight: 700; color: #1e293b;">
                        <i class="fas fa-calendar-alt text-primary me-1"></i> Filter Periode:
                    </span>

                    {{-- Dropdown Bulan di kiri, Tahun di kanan bersampingan langsung --}}
                    <select name="bulan" id="dash_select_bulan" class="form-select form-select-sm" style="width: 140px; height: 32px; font-size: 0.75rem; border-color: #cbd5e1; border-radius: 0.35rem; display: inline-block;">
                        @foreach($bulanList as $bNum => $bNama)
                            <option value="{{ $bNum }}" {{ (int) $bulanIni === (int) $bNum ? 'selected' : '' }}>
                                {{ $bNama }}
                            </option>
                        @endforeach
                    </select>

                    <select name="tahun" id="dash_select_tahun" class="form-select form-select-sm" style="width: 110px; height: 32px; font-size: 0.75rem; border-color: #cbd5e1; border-radius: 0.35rem; display: inline-block;">
                        @foreach($tahunList as $th)
                            <option value="{{ $th }}" {{ (int) $tahunIni === (int) $th ? 'selected' : '' }}>
                                Tahun {{ $th }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1" style="height: 32px; padding: 0 14px; font-size: 0.75rem; font-weight: 600;">
                        <i class="fas fa-filter"></i>
                        <span>Terapkan</span>
                    </button>

                    @if($activeFilterCount > 0)
                        <a href="{{ route('dashboard', ['tab' => $activeTab]) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" style="height: 32px; padding: 0 12px; font-size: 0.75rem;" title="Kembali ke bulan berjalan">
                            <i class="fas fa-redo"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- 3. EMPAT KPI UTAMA (DESAIN EKSEKUTIF, RAPIH, MENGIKUTI PERIODE FILTER DI ATAS) --}}
    <div class="row g-3 mb-3">
        {{-- KPI 1: Penghasilan Bersih Penjualan MP --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card-modern kpi-accent-success">
                <div class="kpi-top-row">
                    <div class="min-w-0">
                        <div class="kpi-label" style="color: #059669;">Penghasilan Bersih MP</div>
                        <div class="kpi-value text-success">Rp {{ number_format($pendapatanEfektif, 0, ',', '.') }}</div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: #ecfdf5; color: #059669;">
                        <i class="fas fa-sack-dollar"></i>
                    </div>
                </div>
                <div class="kpi-footer-row">
                    <span>Omzet: <strong>Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</strong></span>
                    <span class="kpi-pill kpi-pill-success">{{ $jumlahTransaksi }} Pesanan</span>
                </div>
            </div>
        </div>

        {{-- KPI 2: Total Belanja Bahan (HPP) & Biaya Bisnis --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card-modern kpi-accent-info">
                <div class="kpi-top-row">
                    <div class="min-w-0">
                        <div class="kpi-label" style="color: #0284c7;">Belanja Bahan &amp; Biaya</div>
                        <div class="kpi-value text-primary">Rp {{ number_format($totalPembelian + $totalPengeluaran, 0, ',', '.') }}</div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
                        <i class="fas fa-truck-ramp-box"></i>
                    </div>
                </div>
                <div class="kpi-footer-row">
                    <span>HPP: <strong>Rp {{ number_format($totalPembelian, 0, ',', '.') }}</strong></span>
                    <span class="kpi-pill kpi-pill-info">Ads/Ops: Rp {{ number_format($totalPengeluaran / 1000, 0, ',', '.') }}rb</span>
                </div>
            </div>
        </div>

        {{-- KPI 3: Laba Bersih Bisnis --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card-modern {{ $labaBersih >= 0 ? 'kpi-accent-indigo' : 'kpi-accent-danger' }}">
                <div class="kpi-top-row">
                    <div class="min-w-0">
                        <div class="kpi-label">Laba Bersih ({{ $namaBulanIni }})</div>
                        <div class="kpi-value {{ $labaBersih >= 0 ? 'text-success' : 'text-danger' }}">
                            Rp {{ number_format($labaBersih, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: {{ $labaBersih >= 0 ? '#eef2ff' : '#fef2f2' }}; color: {{ $labaBersih >= 0 ? '#4f46e5' : '#dc2626' }};">
                        <i class="fas fa-{{ $labaBersih >= 0 ? 'chart-line' : 'arrow-trend-down' }}"></i>
                    </div>
                </div>
                <div class="kpi-footer-row">
                    <span>Margin Bersih: <strong>{{ $marginBersih }}%</strong></span>
                    <span class="kpi-pill {{ $persenLaba >= 0 ? 'kpi-pill-success' : 'kpi-pill-danger' }}">
                        <i class="fas fa-caret-{{ $persenLaba >= 0 ? 'up' : 'down' }}"></i>
                        {{ $persenLaba >= 0 ? '+' : '' }}{{ number_format($persenLaba, 1) }}% MoM
                    </span>
                </div>
            </div>
        </div>

        {{-- KPI 4: Proyeksi Bulan Depan (Forecasting) --}}
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card-modern kpi-accent-purple">
                <div class="kpi-top-row">
                    <div class="min-w-0">
                        <div class="kpi-label" style="color: #7c3aed;">Forecast {{ $forecastSummary['next_month_label'] }}</div>
                        <div class="kpi-value" style="color: #6d28d9;">Rp {{ number_format($forecastSummary['next_omzet'], 0, ',', '.') }}</div>
                    </div>
                    <div class="kpi-icon-wrap" style="background: #f3e8ff; color: #7c3aed;">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                </div>
                <div class="kpi-footer-row">
                    <span>Est. Laba: <strong>Rp {{ number_format($forecastSummary['next_laba'], 0, ',', '.') }}</strong></span>
                    <span class="kpi-pill kpi-pill-purple">Akurasi {{ number_format($forecastSummary['accuracy'], 1) }}%</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. UNIFIED TABS & ACTION BUTTONS (NAVIGASI FITUR DASHBOARD) --}}
    <div class="card card-modern bg-white mb-2.5">
        <div class="card-body" style="padding: 10px 14px;">
            <div class="dash-toolbar-row">
                {{-- Kiri: 5 Tab Button Navigasi Utama --}}
                <div class="dash-tabs-group" role="tablist">
                    <button type="button" class="dash-tab-btn {{ $activeTab === 'pane-forecast' ? 'active' : '' }}" data-dash-target="pane-forecast">
                        <i class="fas fa-wand-magic-sparkles"></i>
                        <span>Tren &amp; Forecasting</span>
                    </button>
                    <button type="button" class="dash-tab-btn {{ $activeTab === 'pane-marketplace' ? 'active' : '' }}" data-dash-target="pane-marketplace">
                        <i class="fas fa-store"></i>
                        <span>3 Marketplace &amp; Produk</span>
                    </button>
                    <button type="button" class="dash-tab-btn {{ $activeTab === 'pane-operasional' ? 'active' : '' }}" data-dash-target="pane-operasional">
                        <i class="fas fa-cash-register"></i>
                        <span>Biaya, Kas &amp; Stok</span>
                    </button>
                    <button type="button" class="dash-tab-btn {{ $activeTab === 'pane-peramalan-stok' ? 'active' : '' }}" data-dash-target="pane-peramalan-stok">
                        <i class="fas fa-boxes-stacked"></i>
                        <span>Peramalan Stok</span>
                        @if(($stokForecastingSummary['kritis_count'] ?? 0) > 0)
                            <span class="badge bg-danger text-white rounded-pill ms-1" style="font-size: 0.6rem; padding: 0.15rem 0.35rem;">{{ $stokForecastingSummary['kritis_count'] }}</span>
                        @endif
                    </button>
                    <button type="button" class="dash-tab-btn {{ $activeTab === 'pane-aktivitas' ? 'active' : '' }}" data-dash-target="pane-aktivitas">
                        <i class="fas fa-clock-rotate-left"></i>
                        <span>Transaksi Terbaru</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB PANE 1: TREN KEUANGAN 12 BULAN & TEKNOLOGI FORECASTING (DEFAULT)
         ===================================================================== --}}
    <div id="pane-forecast" class="dash-tab-pane {{ $activeTab === 'pane-forecast' ? '' : 'd-none' }}">
        {{-- FEATURE FILTER TAB 1: RENTANG BULAN & HORIZON PERAMALAN (CUSTOM MONTH PICKER INTERAKTIF) --}}
        <div class="feature-filter-card">
            <form method="GET" action="{{ route('dashboard') }}" id="formForecastFilter" class="m-0">
                <input type="hidden" name="tab" value="pane-forecast">
                <input type="hidden" name="dari_bulan" id="val_dari_bulan" value="{{ $dariMonthValue }}">
                <input type="hidden" name="sampai_bulan" id="val_sampai_bulan" value="{{ $sampaiMonthValue }}">

                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{-- Dari Bulan Picker --}}
                    <div class="d-inline-flex align-items-center gap-1.5 position-relative">
                        <span class="dash-filter-label" style="font-size: 0.76rem; font-weight: 700; color: #1e293b;">
                            <i class="fas fa-calendar-alt text-primary"></i>
                            <span>Dari:</span>
                        </span>
                        <div class="custom-month-picker" id="picker_dari_container">
                            <button type="button" class="month-picker-trigger" id="btn_dari_trigger" title="Pilih Bulan & Tahun Awal">
                                <span><i class="fas fa-calendar-day text-secondary me-1.5"></i><span id="label_dari_display">{{ \Carbon\Carbon::createFromDate($dariTahun, $dariBulan, 1)->translatedFormat('F Y') }}</span></span>
                                <i class="fas fa-chevron-down text-muted" style="font-size: 0.65rem;"></i>
                            </button>
                            <div class="month-picker-dropdown d-none" id="dropdown_dari_months">
                                <div class="month-picker-header">
                                    <button type="button" class="btn-picker-nav" id="btn_dari_prev_year" title="Tahun Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                                    <span class="month-picker-year" id="lbl_dari_year">{{ $dariTahun }}</span>
                                    <button type="button" class="btn-picker-nav" id="btn_dari_next_year" title="Tahun Berikutnya"><i class="fas fa-chevron-right"></i></button>
                                </div>
                                <div class="month-picker-grid" id="grid_dari_months"></div>
                            </div>
                        </div>
                    </div>

                    <span class="text-muted fw-bold small px-0.5">s/d</span>

                    {{-- Sampai Bulan Picker --}}
                    <div class="d-inline-flex align-items-center gap-1.5 position-relative">
                        <span class="dash-filter-label" style="font-size: 0.76rem; font-weight: 700; color: #1e293b;">
                            <i class="fas fa-calendar-check text-success"></i>
                            <span>Sampai:</span>
                        </span>
                        <div class="custom-month-picker" id="picker_sampai_container">
                            <button type="button" class="month-picker-trigger" id="btn_sampai_trigger" title="Pilih Bulan & Tahun Akhir">
                                <span><i class="fas fa-calendar-day text-secondary me-1.5"></i><span id="label_sampai_display">{{ \Carbon\Carbon::createFromDate($sampaiTahun, $sampaiBulan, 1)->translatedFormat('F Y') }}</span></span>
                                <i class="fas fa-chevron-down text-muted" style="font-size: 0.65rem;"></i>
                            </button>
                            <div class="month-picker-dropdown d-none" id="dropdown_sampai_months">
                                <div class="month-picker-header">
                                    <button type="button" class="btn-picker-nav" id="btn_sampai_prev_year" title="Tahun Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                                    <span class="month-picker-year" id="lbl_sampai_year">{{ $sampaiTahun }}</span>
                                    <button type="button" class="btn-picker-nav" id="btn_sampai_next_year" title="Tahun Berikutnya"><i class="fas fa-chevron-right"></i></button>
                                </div>
                                <div class="month-picker-grid" id="grid_sampai_months"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Horizon Select --}}
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="dash-filter-label" style="font-size: 0.76rem; font-weight: 700; color: #1e293b;">
                            <i class="fas fa-wand-magic-sparkles text-purple" style="color: #7c3aed;"></i>
                            <span>Horizon:</span>
                        </span>
                        <select name="horizon" class="form-select form-select-sm" style="height: 32px; width: 140px; font-size: 0.75rem; border-color: #cbd5e1; border-radius: 0.35rem; font-weight: 600; color: #1e293b;">
                            <option value="1" {{ (int) $forecastHorizon === 1 ? 'selected' : '' }}>+1 Bulan (Singkat)</option>
                            <option value="3" {{ (int) $forecastHorizon === 3 ? 'selected' : '' }}>+3 Bulan (Kuartal)</option>
                            <option value="6" {{ (int) $forecastHorizon === 6 ? 'selected' : '' }}>+6 Bulan (Semester)</option>
                        </select>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="d-inline-flex align-items-center gap-1">
                        <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1" style="height: 32px; padding: 0 14px; font-size: 0.75rem; font-weight: 600;">
                            <i class="fas fa-filter"></i>
                            <span>Terapkan</span>
                        </button>
                        @if(request()->filled('dari_bulan') || request()->filled('sampai_bulan') || request()->filled('horizon'))
                            <a href="{{ route('dashboard', ['tab' => 'pane-forecast']) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" style="height: 32px; padding: 0 12px; font-size: 0.75rem;" title="Reset filter peramalan">
                                <i class="fas fa-redo"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
        {{-- Card Grafik Utama dengan Summary Strip --}}
        <div class="card card-modern bg-white mb-3">
            <div class="card-header-clean">
                <div class="card-header-title-wrap">
                    <span class="header-icon-badge" style="background: #eef2ff; color: #26476f;">
                        <i class="fas fa-chart-line"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.92rem;">
                            Grafik Tren Historis ({{ count($labels) }} Bulan) &amp; Proyeksi Time-Series Forecasting (+{{ $forecastHorizon }} Bulan)
                        </h6>
                        <div class="text-muted" style="font-size: 0.74rem; margin-top: 2px;">
                            Garis utuh = Aktual Historis &bull; Area berarsir kanan = Zona Proyeksi Holt’s Smoothing &amp; Confidence Interval 90%
                        </div>
                    </div>
                </div>

                {{-- Segmented Control Mode Grafik + Info Rumus --}}
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="chart-mode-group">
                        <button type="button" class="chart-mode-btn active" data-chart-mode="utama">
                            <i class="fas fa-layer-group"></i>
                            <span>Omzet &amp; Laba</span>
                        </button>
                        <button type="button" class="chart-mode-btn" data-chart-mode="omzet">
                            <i class="fas fa-bullseye"></i>
                            <span>Fokus Omzet (90% CI)</span>
                        </button>
                        <button type="button" class="chart-mode-btn" data-chart-mode="lengkap">
                            <i class="fas fa-sliders"></i>
                            <span>Semua Metrik</span>
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#modalRumusForecastKeuangan">
                        <i class="fas fa-circle-info me-1"></i>Info Rumus
                    </button>
                </div>
            </div>

            {{-- Executive Summary Strip di Bawah Header Grafik --}}
            <div class="chart-summary-strip">
                <div class="chart-summary-item">
                    <div class="chart-summary-label">Metode Forecasting</div>
                    <div class="chart-summary-value" style="font-size: 0.85rem; color: #26476f;">Holt’s Double Exponential</div>
                    <div class="chart-summary-sub">Parameter &alpha;=0.45, &beta;=0.25, &phi;=0.90</div>
                </div>
                <div class="chart-summary-item">
                    <div class="chart-summary-label">Target Omzet ({{ $forecastSummary['next_month_label'] }})</div>
                    <div class="chart-summary-value text-success">Rp {{ number_format($forecastSummary['next_omzet'], 0, ',', '.') }}</div>
                    <div class="chart-summary-sub">Bersih: Rp {{ number_format($forecastSummary['next_bersih'], 0, ',', '.') }}</div>
                </div>
                <div class="chart-summary-item">
                    <div class="chart-summary-label">Proyeksi Laba ({{ $forecastSummary['next_month_label'] }})</div>
                    <div class="chart-summary-value" style="color: #4f46e5;">Rp {{ number_format($forecastSummary['next_laba'], 0, ',', '.') }}</div>
                    <div class="chart-summary-sub">Momentum: {{ ucfirst($forecastSummary['trend_direction']) }} ({{ $forecastSummary['growth_rate'] >= 0 ? '+' : '' }}{{ $forecastSummary['growth_rate'] }}%/bln)</div>
                </div>
                <div class="chart-summary-item">
                    <div class="chart-summary-label">Rentang Kepercayaan 90% CI</div>
                    <div class="chart-summary-value" style="font-size: 0.85rem; color: #0f172a;">
                        Rp {{ number_format(($forecastTable[0]['omzet_min'] ?? 0) / 1000000, 1, ',', '.') }}jt &ndash; Rp {{ number_format(($forecastTable[0]['omzet_max'] ?? 0) / 1000000, 1, ',', '.') }}jt
                    </div>
                    <div class="chart-summary-sub">Akurasi Model Historis: <strong>{{ number_format($forecastSummary['accuracy'], 1) }}%</strong></div>
                </div>
            </div>

            <div class="card-body" style="padding: 20px 20px 16px;">
                <div style="position: relative; height: 340px; width: 100%;">
                    <canvas id="chartTrenForecast"></canvas>
                </div>
            </div>
        </div>

        {{-- Card Tabel Matriks Hasil Forecasting --}}
        <div class="card card-modern bg-white">
            <div class="card-header-clean">
                <div class="card-header-title-wrap">
                    <span class="header-icon-badge" style="background: #f3e8ff; color: #7c3aed;">
                        <i class="fas fa-table"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.92rem;">
                            Tabel Matriks Proyeksi Keuangan {{ $forecastHorizon }} Bulan ke Depan
                        </h6>
                        <div class="text-muted" style="font-size: 0.74rem; margin-top: 2px;">
                            Rincian proyeksi Omzet Kotor, Penghasilan Bersih Seller, Belanja Bahan (HPP), Biaya Bisnis &amp; Estimasi Laba Bersih
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalRumusForecastKeuangan">
                    <i class="fas fa-square-root-variable me-1 text-primary"></i>
                    <span>Info Rumus Forecasting</span>
                </button>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-produk align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Bulan Proyeksi</th>
                                <th class="text-end">Prediksi Omzet Kotor</th>
                                <th class="text-center">Rentang Kepercayaan (90% CI)</th>
                                <th class="text-end">Prediksi Penghasilan Bersih</th>
                                <th class="text-end">Est. Belanja Bahan (HPP)</th>
                                <th class="text-end">Est. Biaya Bisnis &amp; Ads</th>
                                <th class="text-end">Prediksi Laba Bersih</th>
                                <th class="text-center pe-4">Est. Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($forecastTable as $fcRow)
                                <tr>
                                    <td class="ps-4 fw-bold text-dark">
                                        <i class="fas fa-calendar-plus text-primary me-2"></i>{{ $fcRow['periode'] }}
                                    </td>
                                    <td class="text-end fw-bold font-monospace text-dark">
                                        Rp {{ number_format($fcRow['omzet'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.72rem; padding: 5px 10px;">
                                            Rp {{ number_format($fcRow['omzet_min'], 0, ',', '.') }} &ndash; Rp {{ number_format($fcRow['omzet_max'], 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold font-monospace text-success">
                                        Rp {{ number_format($fcRow['bersih'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end font-monospace" style="color: #0284c7;">
                                        Rp {{ number_format($fcRow['pembelian'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end font-monospace" style="color: #d97706;">
                                        Rp {{ number_format($fcRow['pengeluaran'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-bold font-monospace {{ $fcRow['laba'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        Rp {{ number_format($fcRow['laba'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-center pe-4">
                                        <span class="badge {{ $fcRow['margin'] >= 15 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }}" style="padding: 5px 10px;">
                                            {{ $fcRow['margin'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB PANE 2: ANALITIK 3 MARKETPLACE & DEMAND FORECASTING PRODUK
         ===================================================================== --}}
    <div id="pane-marketplace" class="dash-tab-pane {{ $activeTab === 'pane-marketplace' ? '' : 'd-none' }}">
        {{-- FEATURE FILTER TAB 2: FILTER CHANNEL & CARI PRODUK TERLARIS --}}
        <div class="feature-filter-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="dash-filter-label">
                        <i class="fas fa-store text-primary"></i>
                        <span>Filter Channel:</span>
                    </span>
                    <div class="d-flex align-items-center gap-1" id="filterMarketplaceChannelGroup">
                        <button type="button" class="filter-pill-btn active" data-mp-channel="all">
                            <i class="fas fa-border-all"></i> Semua Channel
                        </button>
                        <button type="button" class="filter-pill-btn" data-mp-channel="shopee">
                            <i class="fas fa-bag-shopping text-warning"></i> Shopee
                        </button>
                        <button type="button" class="filter-pill-btn" data-mp-channel="tiktok">
                            <i class="fab fa-tiktok text-dark"></i> TikTok Shop
                        </button>
                        <button type="button" class="filter-pill-btn" data-mp-channel="lazada">
                            <i class="fas fa-store text-primary"></i> Lazada
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 210px; height: 28px;">
                        <span class="input-group-text bg-light border-end-0 text-muted py-0 px-2" style="font-size: 0.72rem;"><i class="fas fa-search"></i></span>
                        <input type="text" id="searchTopProduk" class="form-control border-start-0 py-0" placeholder="Cari souvenir terlaris..." style="font-size: 0.74rem; height: 28px;">
                    </div>
                </div>
            </div>
        </div>

        {{-- Baris Ringkasan 3 Channel Marketplace (Grid 3 Kolom Proporsional) --}}
        <div class="row g-3 mb-3">
            @foreach($channelStats as $chKey => $ch)
                @php
                    $accentClass = $chKey === 'shopee' ? 'kpi-accent-warning' : ($chKey === 'tiktok' ? 'kpi-accent-indigo' : 'kpi-accent-info');
                    $iconBg      = $chKey === 'shopee' ? '#fff7ed' : ($chKey === 'tiktok' ? '#f1f5f9' : '#eff6ff');
                    $iconColor   = $chKey === 'shopee' ? '#ea580c' : ($chKey === 'tiktok' ? '#0f172a' : '#2563eb');
                    $barColor    = $chKey === 'shopee' ? '#f97316' : ($chKey === 'tiktok' ? '#334155' : '#2563eb');
                @endphp
                <div class="col-12 col-md-4 channel-card-col" data-channel-card="{{ $chKey }}">
                    <div class="kpi-card-modern {{ $accentClass }}">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center" style="gap: 12px;">
                                <div class="kpi-icon-wrap" style="background: {{ $iconBg }}; color: {{ $iconColor }}; width: 40px; height: 40px; font-size: 1rem;">
                                    <i class="fas fa-bag-shopping"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size: 0.92rem;">{{ $ch['label'] }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $ch['transaksi'] }} pesanan aktif / selesai</div>
                                </div>
                            </div>
                            <span class="kpi-pill kpi-pill-info">{{ $ch['share'] }}% Pangsa</span>
                        </div>

                        {{-- Progress Bar Pangsa Omzet --}}
                        <div class="progress mt-3" style="height: 5px; background: #f1f5f9; border-radius: 999px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ max(4, $ch['share']) }}%; background: {{ $barColor }}; border-radius: 999px;"></div>
                        </div>

                        {{-- 3-Column Mini Metrics Box (Anti Bertumpuk) --}}
                        <div class="mp-metrics-grid">
                            <div class="mp-metric-box">
                                <div class="mp-metric-label">Omzet Kotor</div>
                                <div class="mp-metric-val text-dark">Rp {{ number_format($ch['omzet'], 0, ',', '.') }}</div>
                            </div>
                            <div class="mp-metric-box">
                                <div class="mp-metric-label">Dana Bersih</div>
                                <div class="mp-metric-val text-success">Rp {{ number_format($ch['bersih'], 0, ',', '.') }}</div>
                            </div>
                            <div class="mp-metric-box">
                                <div class="mp-metric-label">Forecast Depan</div>
                                <div class="mp-metric-val" style="color: #6d28d9;">Rp {{ number_format($ch['forecast_next'], 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3">
            {{-- Grafik Komparasi 3 Marketplace --}}
            <div class="col-12 col-xl-5">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #fff7ed; color: #ea580c;">
                                <i class="fas fa-store"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Komparasi &amp; Prediksi 3 Marketplace</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Omzet Kotor vs Penghasilan Bersih vs Forecast</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <div style="position: relative; height: 290px; width: 100%;">
                            <canvas id="chartMarketplace"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Top 5 Produk Terlaris & Demand Forecasting --}}
            <div class="col-12 col-xl-7">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #fef9c3; color: #ca8a04;">
                                <i class="fas fa-trophy"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Top 5 Souvenir Terlaris &amp; Demand Forecasting</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Prediksi permintaan &amp; estimasi restock produk bulan depan</div>
                            </div>
                        </div>
                        @can('produk-list')
                            <a href="{{ route('produk.index') }}" class="btn-primary-custom">
                                <i class="fas fa-gift"></i>
                                <span>Katalog Souvenir</span>
                            </a>
                        @endcan
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-produk align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3" style="width: 45px;">#</th>
                                        <th>Produk Souvenir</th>
                                        <th class="text-center">Terjual</th>
                                        <th class="text-end">Omzet</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-center">Forecast Qty</th>
                                        <th class="text-center pe-3">Saran Restock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topProduk as $idx => $tp)
                                        <tr class="top-produk-row" data-top-produk-name="{{ strtolower($tp->nama_produk) }}" data-channels="{{ strtolower($tp->channels ?? '') }}">
                                            <td class="ps-3 fw-bold text-muted">{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $tp->nama_produk }}</div>
                                                @if(!empty($tp->channels))
                                                    <div class="d-flex align-items-center gap-1 mt-1">
                                                        @foreach(explode(',', $tp->channels) as $ch)
                                                            @if($ch === 'shopee')
                                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0.5 px-1.5" style="font-size: 0.65rem;"><i class="fas fa-bag-shopping me-1"></i>Shopee</span>
                                                            @elseif($ch === 'tiktok')
                                                                <span class="badge bg-dark-subtle text-dark border border-dark-subtle py-0.5 px-1.5" style="font-size: 0.65rem;"><i class="fab fa-tiktok me-1"></i>TikTok</span>
                                                            @elseif($ch === 'lazada')
                                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0.5 px-1.5" style="font-size: 0.65rem;"><i class="fas fa-store me-1"></i>Lazada</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-center font-monospace fw-bold">
                                                {{ number_format($tp->total_qty, 0, ',', '.') }} {{ $tp->satuan }}
                                            </td>
                                            <td class="text-end font-monospace text-success fw-semibold">
                                                Rp {{ number_format($tp->total_omzet, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center font-monospace">
                                                {{ number_format($tp->stok_saat_ini, 0, ',', '.') }} {{ $tp->satuan }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="padding: 5px 10px;">
                                                    {{ number_format($tp->forecast_qty, 0, ',', '.') }} {{ $tp->satuan }}
                                                </span>
                                            </td>
                                            <td class="text-center pe-3">
                                                @if($tp->rekomendasi_produksi > 0)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold font-monospace" style="padding: 5px 10px;">
                                                        +{{ number_format($tp->rekomendasi_produksi, 0, ',', '.') }} {{ $tp->satuan }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="padding: 5px 10px;">
                                                        Stok Cukup
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data penjualan pada periode ini.</td>
                                        </tr>
                                    @endforelse
                                    <tr id="emptyTopProdukRow" style="display: none;">
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="fas fa-info-circle me-1"></i> Tidak ada produk souvenir yang cocok dengan filter channel / pencarian.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB PANE 3: BIAYA OPERASIONAL, MODAL TOKO & ARUS KAS
         ===================================================================== --}}
    <div id="pane-operasional" class="dash-tab-pane {{ $activeTab === 'pane-operasional' ? '' : 'd-none' }}">
        {{-- FEATURE FILTER TAB 3: FILTER KATEGORI PENGELUARAN --}}
        <div class="feature-filter-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="dash-filter-label">
                        <i class="fas fa-cash-register text-primary"></i>
                        <span>Filter Alokasi Kas:</span>
                    </span>
                    <div class="d-flex align-items-center gap-1" id="filterOperasionalGroup">
                        <button type="button" class="filter-pill-btn active" data-filter-operasional="all">
                            <i class="fas fa-border-all"></i> Semua Alokasi
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-operasional="bahan">
                            <i class="fas fa-boxes-packing text-info"></i> Belanja Bahan (HPP)
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-operasional="biaya">
                            <i class="fas fa-bullhorn text-warning"></i> Operasional &amp; Ads
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-operasional="prive">
                            <i class="fas fa-hand-holding-dollar text-danger"></i> Prive &amp; Kasbon
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap text-muted small" style="font-size: 0.75rem;">
                    <span id="lblKasKeluarWrap">Total Kas Keluar ({{ $namaBulanIni }}): <strong class="text-danger" id="summaryKasKeluar">Rp {{ number_format($totalPembelian + $totalPengeluaran, 0, ',', '.') }}</strong></span>
                </div>
            </div>
        </div>

        {{-- Baris 1: Grafik Pengeluaran 12 Bulan (7 Kolom) & Struktur Arus Kas/Modal (5 Kolom) --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-7 alokasi-col" data-alokasi="bahan biaya">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #ecfdf5; color: #059669;">
                                <i class="fas fa-chart-column"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Tren Pengeluaran Toko (Modal Bahan vs Biaya Operasional)</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Belanja Modal Bahan: <strong>Rp {{ number_format($totalPembelian, 0, ',', '.') }}</strong> &bull; Operasional/Ads: <strong>Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <div style="position: relative; height: 280px; width: 100%;">
                            <canvas id="chartTrenPengeluaran"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-5 alokasi-col" data-alokasi="prive">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #e0f2fe; color: #0284c7;">
                                <i class="fas fa-scale-balanced"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Struktur Arus Kas, Modal Owner, Prive &amp; Kasbon</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Modal Disetor: Rp {{ number_format($totalModalDisetor, 0, ',', '.') }} &bull; Kasbon Aktif: Rp {{ number_format($totalKasbonAktif, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <div style="position: relative; height: 280px; width: 100%;">
                            <canvas id="chartArusKasModal"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Baris 2: Distribusi Biaya Bisnis (6 Kolom) & Distribusi Kategori Katalog (6 Kolom) --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-6 alokasi-col" data-alokasi="biaya">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #fffbeb; color: #d97706;">
                                <i class="fas fa-credit-card"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Distribusi Biaya Operasional &amp; Ads per Kategori</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Komposisi pengeluaran bisnis pada bulan {{ $namaBulanIni }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <div style="position: relative; height: 250px; width: 100%;">
                            <canvas id="chartBiayaKategori"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6 alokasi-col" data-alokasi="bahan">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #eef2ff; color: #4f46e5;">
                                <i class="fas fa-tags"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Distribusi Kategori Produk Souvenir ({{ $totalProduk }} SKU)</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">{{ $totalProduk }} Katalog Souvenir Jadi di {{ $totalKategori }} Kategori</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px;">
                        <div style="position: relative; height: 250px; width: 100%;">
                            <canvas id="chartKategori"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Baris 3: Tabel Peringatan Stok Menipis Full Width --}}
        <div class="card card-modern bg-white alokasi-col mb-3" data-alokasi="bahan">
            <div class="card-header-clean">
                <div class="card-header-title-wrap">
                    <span class="header-icon-badge" style="background: #fef2f2; color: #dc2626;">
                        <i class="fas fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Peringatan Stok Menipis (Katalog Souvenir)</h6>
                        <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Daftar SKU souvenir yang mencapai atau berada di bawah ambang stok minimal toko</div>
                    </div>
                </div>
                @can('produk-list')
                    <a href="{{ route('produk.index', ['stok_status' => 'menipis']) }}" class="btn-primary-custom">
                        <i class="fas fa-boxes-stacked"></i>
                        <span>Cek Stok Souvenir</span>
                    </a>
                @endcan
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-produk align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Kode SKU</th>
                                <th>Nama Produk Souvenir</th>
                                <th>Kategori</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-center pe-4">Batas Minimal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($produkStokMenipis as $psm)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge-kode">{{ $psm->kode_produk }}</span>
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $psm->nama_produk }}</td>
                                    <td class="text-muted">{{ $psm->kategori->nama_kategori ?? '-' }}</td>
                                    <td class="text-center">
                                        @if($psm->stok <= 0)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold" style="padding: 5px 10px;">Habis (0)</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-bold font-monospace" style="padding: 5px 10px;">
                                                {{ number_format($psm->stok) }} {{ $psm->satuan->singkatan ?? 'pcs' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-4 font-monospace text-muted">{{ number_format($psm->stok_minimal) }} {{ $psm->satuan->singkatan ?? 'pcs' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-success fw-semibold">
                                        <i class="fas fa-circle-check me-1"></i> Seluruh stok Produk Souvenir berada di level aman.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB PANE: PERAMALAN & PROYEKSI STOK SOUVENIR (STOCK FORECASTING)
         ===================================================================== --}}
    <div id="pane-peramalan-stok" class="dash-tab-pane {{ $activeTab === 'pane-peramalan-stok' ? '' : 'd-none' }}">
        {{-- FEATURE FILTER TAB 4: FILTER STATUS RISIKO & PENCARIAN SKU --}}
        <div class="feature-filter-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="dash-filter-label">
                        <i class="fas fa-filter text-primary"></i>
                        <span>Filter Status Stok:</span>
                    </span>
                    <div class="d-flex align-items-center gap-1" id="filterStokStatusGroup">
                        <button type="button" class="filter-pill-btn active" data-filter-status="all">
                            <i class="fas fa-boxes-stacked"></i> Semua ({{ count($stokForecasting) }})
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-status="kritis" style="border-color: #fca5a5; color: #dc2626;">
                            <span class="badge bg-danger rounded-circle p-1 me-1"></span> Kritis ({{ $stokForecastingSummary['kritis_count'] }})
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-status="restock" style="border-color: #fde047; color: #b45309;">
                            <span class="badge bg-warning rounded-circle p-1 me-1"></span> Perlu Restock ({{ $stokForecastingSummary['restock_count'] }})
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-status="aman" style="border-color: #86efac; color: #16a34a;">
                            <span class="badge bg-success rounded-circle p-1 me-1"></span> Aman ({{ $stokForecastingSummary['aman_count'] + $stokForecastingSummary['surplus_count'] }})
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px; height: 28px;">
                        <span class="input-group-text bg-light border-end-0 text-muted py-0 px-2" style="font-size: 0.72rem;"><i class="fas fa-search"></i></span>
                        <input type="text" id="searchStokForecasting" class="form-control border-start-0 py-0" placeholder="Cari nama / kode produk..." style="font-size: 0.74rem; height: 28px;">
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 1: KPI Summary Cards Peramalan Stok --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card card-modern p-3 border-start border-4 border-danger h-100 stok-summary-card" data-stok-trigger="kritis" style="cursor: pointer;" title="Klik untuk filter hanya produk kritis">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Kritis / Habis Segera</div>
                            <div class="fs-4 fw-bold text-danger">{{ $stokForecastingSummary['kritis_count'] }} <span class="fs-6 fw-normal text-muted">SKU</span></div>
                            <div class="small text-muted mt-1">Stok &le; 0 atau habis dlm &le; 7 hari</div>
                        </div>
                        <div class="p-2.5 rounded-3 bg-danger-subtle text-danger fs-4">
                            <i class="fas fa-triangle-exclamation"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card card-modern p-3 border-start border-4 border-warning h-100 stok-summary-card" data-stok-trigger="restock" style="cursor: pointer;" title="Klik untuk filter hanya produk perlu restock">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Perlu Restock Segera</div>
                            <div class="fs-4 fw-bold text-warning-emphasis">{{ $stokForecastingSummary['restock_count'] }} <span class="fs-6 fw-normal text-muted">SKU</span></div>
                            <div class="small text-muted mt-1">Sisa 8 - 14 hari / batas minimal</div>
                        </div>
                        <div class="p-2.5 rounded-3 bg-warning-subtle text-warning fs-4">
                            <i class="fas fa-boxes-packing"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card card-modern p-3 border-start border-4 border-success h-100 stok-summary-card" data-stok-trigger="aman" style="cursor: pointer;" title="Klik untuk filter hanya produk aman">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Stok Aman &amp; Cukup</div>
                            <div class="fs-4 fw-bold text-success">{{ $stokForecastingSummary['aman_count'] + $stokForecastingSummary['surplus_count'] }} <span class="fs-6 fw-normal text-muted">SKU</span></div>
                            <div class="small text-muted mt-1">Runway stok &gt; 14 hari</div>
                        </div>
                        <div class="p-2.5 rounded-3 bg-success-subtle text-success fs-4">
                            <i class="fas fa-circle-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card card-modern p-3 border-start border-4 border-primary h-100 stok-summary-card" data-stok-trigger="all" style="cursor: pointer;" title="Klik untuk menampilkan semua produk">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Total Rekomendasi Restock</div>
                            <div class="fs-4 fw-bold text-primary">{{ number_format($stokForecastingSummary['total_rekomendasi_unit']) }} <span class="fs-6 fw-normal text-muted">Unit</span></div>
                            <div class="small text-muted mt-1">Estimasi kebutuhan restock bulan depan</div>
                        </div>
                        <div class="p-2.5 rounded-3 bg-primary-subtle text-primary fs-4">
                            <i class="fas fa-dolly"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 1.5: Grafik Peramalan Stok & Top 10 Prioritas Restock --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-7">
                <div class="card card-modern h-100">
                    <div class="card-header border-bottom py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.88rem;">
                                <i class="fas fa-chart-line me-2 text-primary"></i>Grafik Peramalan Permintaan &amp; Stok Akhir (Holt's DES)
                            </h6>
                            <div class="text-muted" style="font-size: 0.71rem; margin-top: 1px;">
                                Akurasi Model: <strong class="text-success">{{ number_format($chartStokForecastData['accuracy'], 1) }}%</strong>
                                (MAPE {{ number_format($chartStokForecastData['mape'], 1) }}%) &bull;
                                Prediksi Keluar Bulan Depan: <strong class="text-primary">{{ number_format($chartStokForecastData['next_keluar'], 0, ',', '.') }} unit</strong>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1" style="font-size: 0.7rem;">
                                Horizon {{ $forecastHorizon }} Bulan
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#modalRumusPeramalanStok">
                                <i class="fas fa-circle-info me-1"></i>Info Rumus
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div style="position: relative; height: 270px; width: 100%;">
                            <canvas id="chartPeramalanStokTimeSeries"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="card card-modern h-100">
                    <div class="card-header border-bottom py-2.5 px-3">
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.88rem;">
                            <i class="fas fa-boxes-stacked me-2 text-danger"></i>Top 10 SKU Prioritas Restock
                        </h6>
                        <div class="text-muted" style="font-size: 0.71rem; margin-top: 1px;">Perbandingan Stok Akhir vs Peramalan Kebutuhan Bulan Depan</div>
                    </div>
                    <div class="card-body p-3">
                        <div style="position: relative; height: 270px; width: 100%;">
                            <canvas id="chartTopRestockStok"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 2: Tabel Matriks Proyeksi Peramalan Stok Lengkap --}}
        <div class="card card-modern mb-3">
            <div class="card-header border-bottom py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.88rem;"><i class="fas fa-chart-pie me-2 text-primary"></i>Matriks Peramalan &amp; Proyeksi Kebutuhan Stok Souvenir</h6>
                    <div class="text-muted" style="font-size: 0.71rem; margin-top: 1px;">Estimasi hari habis (Runway Days) &amp; rekomendasi restock dihitung dari laju penjualan 30 hari terakhir.</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalRumusPeramalanStok">
                        <i class="fas fa-square-root-variable me-1 text-primary"></i>
                        <span>Info Rumus Peramalan</span>
                    </button>
                    <a href="{{ route('produk.index') }}" class="btn-primary-custom">
                        <i class="fas fa-gift"></i>
                        <span>Katalog Souvenir</span>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-produk align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-center ps-3 py-2">No</th>
                                <th class="py-2">Kode Barang</th>
                                <th class="py-2">Nama Barang</th>
                                <th class="py-2">Kategori</th>
                                <th class="text-center py-2">Satuan</th>
                                <th class="text-end py-2">Harga Jual (Rp)</th>
                                <th class="text-end py-2">Harga Beli Estimasi (Rp)</th>
                                <th class="text-center py-2">Stok Awal</th>
                                <th class="text-center py-2">Barang Keluar (Terjual)</th>
                                <th class="text-center py-2">Stok Akhir</th>
                                <th class="text-end py-2">Nilai Stok Akhir (Rp)</th>
                                <th class="text-end py-2">Nilai Penjualan (Rp)</th>
                                <th class="text-center py-2">Peramalan Kebutuhan</th>
                                <th class="text-center py-2">Estimasi Habis</th>
                                <th class="text-center py-2">Status Prediktif</th>
                                <th class="text-end pe-3 py-2">Rekomendasi Restock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stokForecasting as $sf)
                                <tr class="stok-forecast-row" data-stok-status="{{ $sf->status_key }}" data-nama-produk="{{ strtolower($sf->nama_produk) }}" data-kode-produk="{{ strtolower($sf->kode_produk) }}">
                                    <td class="text-center ps-3 font-monospace text-muted">{{ $sf->no }}</td>
                                    <td class="text-nowrap">
                                        <span class="badge-kode">{{ $sf->kode_produk }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('produk.show', $sf->id) }}" class="fw-bold text-dark text-decoration-none">
                                            {{ $sf->nama_produk }}
                                        </a>
                                    </td>
                                    <td class="text-muted">{{ $sf->kategori }}</td>
                                    <td class="text-center text-muted">{{ $sf->satuan }}</td>
                                    <td class="text-end font-monospace">{{ number_format($sf->harga_jual, 0, ',', '.') }}</td>
                                    <td class="text-end font-monospace text-muted">{{ number_format($sf->harga_beli, 0, ',', '.') }}</td>
                                    <td class="text-center font-monospace">{{ number_format($sf->stok_awal, 0, ',', '.') }}</td>
                                    <td class="text-center fw-semibold font-monospace text-primary">{{ number_format($sf->barang_keluar, 0, ',', '.') }}</td>
                                    <td class="text-center fw-bold font-monospace {{ $sf->stok_akhir <= $sf->stok_minimal ? 'text-danger' : 'text-dark' }}">
                                        {{ number_format($sf->stok_akhir, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end font-monospace">{{ number_format($sf->nilai_stok_akhir, 0, ',', '.') }}</td>
                                    <td class="text-end fw-semibold font-monospace text-success">{{ number_format($sf->nilai_penjualan, 0, ',', '.') }}</td>
                                    <td class="text-center font-monospace fw-semibold" style="color: #6d28d9;">
                                        {{ number_format($sf->prediksi_kebutuhan, 0, ',', '.') }} {{ $sf->satuan }}
                                    </td>
                                    <td class="text-center">
                                        @if($sf->stok_akhir <= 0)
                                            <span class="badge bg-danger text-white rounded-pill px-2.5 py-1">Habis</span>
                                        @elseif($sf->runway_days >= 999)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1">&infin; Aman</span>
                                        @else
                                            <span class="badge bg-{{ $sf->status_badge }} text-white rounded-pill px-2.5 py-1 font-monospace">
                                                ~{{ $sf->runway_days }} Hari
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-{{ $sf->status_badge }}-subtle text-{{ $sf->status_badge }} border border-{{ $sf->status_badge }}-subtle px-2.5 py-1 fw-bold rounded-pill">
                                            {{ $sf->status_label }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 font-monospace">
                                        @if($sf->rekomendasi_restock > 0)
                                            <span class="fw-bold text-danger">+{{ number_format($sf->rekomendasi_restock, 0, ',', '.') }}</span>
                                            <span class="text-muted" style="font-size: 0.72rem;">{{ $sf->satuan }}</span>
                                        @else
                                            <span class="text-success fw-semibold"><i class="fas fa-check me-1"></i>Tercukupi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="text-center py-4 text-muted">Belum ada data produk souvenir.</td>
                                </tr>
                            @endforelse
                            <tr id="emptyStokRow" style="display: none;">
                                <td colspan="16" class="text-center py-4 text-muted">
                                    <i class="fas fa-info-circle me-1"></i> Tidak ada data produk yang cocok dengan filter status / pencarian.
                                </td>
                            </tr>
                        </tbody>
                        @if($stokForecasting->isNotEmpty())
                            <tfoot>
                                <tr class="table-light fw-bold">
                                    <td colspan="7" class="ps-3 py-2 text-uppercase">TOTAL</td>
                                    <td class="text-center py-2 font-monospace">{{ number_format($stokForecastingSummary['total_stok_awal'], 0, ',', '.') }}</td>
                                    <td class="text-center py-2 font-monospace text-primary">{{ number_format($stokForecastingSummary['total_barang_keluar'], 0, ',', '.') }}</td>
                                    <td class="text-center py-2 font-monospace">{{ number_format($stokForecastingSummary['total_stok_akhir'], 0, ',', '.') }}</td>
                                    <td class="text-end py-2 font-monospace">{{ number_format($stokForecastingSummary['total_nilai_stok_akhir'], 0, ',', '.') }}</td>
                                    <td class="text-end py-2 font-monospace text-success">{{ number_format($stokForecastingSummary['total_nilai_penjualan'], 0, ',', '.') }}</td>
                                    <td class="text-center py-2 font-monospace" style="color: #6d28d9;">{{ number_format($stokForecastingSummary['total_prediksi_kebutuhan'], 0, ',', '.') }}</td>
                                    <td colspan="2"></td>
                                    <td class="text-end pe-3 py-2 font-monospace text-danger">+{{ number_format($stokForecastingSummary['total_rekomendasi_unit'], 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB PANE 4: AKTIVITAS TRANSAKSI TERBARU (TABEL LEBAR & RAPIH)
         ===================================================================== --}}
    <div id="pane-aktivitas" class="dash-tab-pane {{ $activeTab === 'pane-aktivitas' ? '' : 'd-none' }}">
        {{-- FEATURE FILTER TAB 5: FILTER PESANAN MARKETPLACE --}}
        <div class="feature-filter-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="dash-filter-label">
                        <i class="fas fa-filter text-primary"></i>
                        <span>Filter Pesanan:</span>
                    </span>
                    <div class="d-flex align-items-center gap-1" id="filterAktivitasChannelGroup">
                        <button type="button" class="filter-pill-btn active" data-filter-trx-channel="all">
                            <i class="fas fa-border-all"></i> Semua Channel
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-trx-channel="shopee">
                            <i class="fas fa-bag-shopping text-warning"></i> Shopee
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-trx-channel="tiktok">
                            <i class="fab fa-tiktok text-dark"></i> TikTok Shop
                        </button>
                        <button type="button" class="filter-pill-btn" data-filter-trx-channel="lazada">
                            <i class="fas fa-store text-primary"></i> Lazada
                        </button>
                    </div>
                </div>
                <div class="text-muted small">
                    <i class="fas fa-clock-rotate-left me-1"></i>5 Pesanan &amp; 5 Belanja Bahan Terkini
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- Pesanan Marketplace Terbaru --}}
            <div class="col-12 col-xl-6">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #eef2ff; color: #26476f;">
                                <i class="fas fa-boxes-packing"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Pesanan Marketplace ({{ $namaBulanIni }})</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Transaksi penjualan Shopee, TikTok Shop &amp; Lazada</div>
                            </div>
                        </div>
                        @can('penjualan-list')
                            <a href="{{ route('transaksi-penjualan.index') }}" class="btn-primary-custom">
                                <i class="fas fa-arrow-right"></i>
                                <span>Semua Pesanan</span>
                            </a>
                        @endcan
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-produk align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Kode Transaksi</th>
                                        <th>Channel &amp; Pelanggan</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-center pe-3 col-freeze-aksi">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($transaksiTerbaru as $trx)
                                        <tr class="trx-penjualan-row" data-trx-channel="{{ strtolower($trx->channel ?? 'mp') }}">
                                            <td class="ps-3">
                                                <span class="badge-kode">{{ $trx->kode_transaksi }}</span>
                                                <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $trx->tanggal->translatedFormat('d M Y') }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ strtoupper($trx->channel ?? 'MP') }} &bull; {{ $trx->nama_pelanggan ?: 'Pembeli MP' }}</div>
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ $trx->details->count() }} macam produk</div>
                                            </td>
                                            <td class="text-end fw-bold font-monospace text-success">
                                                Rp {{ number_format($trx->grand_total, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center pe-3 col-freeze-aksi">
                                                @can('penjualan-list')
                                                    <a href="{{ route('transaksi-penjualan.show', $trx) }}" class="btn-action-icon" title="Lihat Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada transaksi penjualan pada bulan {{ $namaBulanIni }}.</td></tr>
                                    @endforelse
                                    <tr id="emptyTrxRow" style="display: none;">
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="fas fa-info-circle me-1"></i> Tidak ada pesanan untuk channel yang dipilih pada bulan ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Belanja Modal Bahan Terbaru --}}
            <div class="col-12 col-xl-6">
                <div class="card card-modern bg-white h-100">
                    <div class="card-header-clean">
                        <div class="card-header-title-wrap">
                            <span class="header-icon-badge" style="background: #e0f2fe; color: #0284c7;">
                                <i class="fas fa-boxes-packing"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Belanja Modal Bahan ({{ $namaBulanIni }})</h6>
                                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">Catatan pengeluaran modal bahan baku &amp; jasa produksi toko</div>
                            </div>
                        </div>
                        @can('pengeluaran-list')
                            <a href="{{ route('pengeluaran.index') }}" class="btn-primary-custom">
                                <i class="fas fa-arrow-right"></i>
                                <span>Semua Pengeluaran</span>
                            </a>
                        @endcan
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-produk align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Kode</th>
                                        <th>Keterangan Biaya</th>
                                        <th class="text-end">Jumlah</th>
                                        <th class="text-center pe-3 col-freeze-aksi">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pembelianTerbaru as $pbl)
                                        <tr>
                                            <td class="ps-3">
                                                <span class="badge-kode">{{ $pbl->kode_pengeluaran }}</span>
                                                <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $pbl->tanggal->translatedFormat('d M Y') }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $pbl->keterangan }}</div>
                                                <div class="text-muted" style="font-size: 0.7rem;">Kategori: {{ $pbl->kategori_label }}</div>
                                            </td>
                                            <td class="text-end fw-bold font-monospace text-primary">
                                                Rp {{ number_format($pbl->jumlah, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center pe-3 col-freeze-aksi">
                                                @can('pengeluaran-edit')
                                                    <a href="{{ route('pengeluaran.edit', $pbl) }}" class="btn-action-icon btn-action-edit" title="Edit Pengeluaran">
                                                        <i class="fas fa-pen-to-square"></i>
                                                    </a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada transaksi belanja bahan pada bulan {{ $namaBulanIni }}.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- MODAL INFO RUMUS PERAMALAN STOK (DINAMIS SESUAI FILTER) --}}
@php
    $sampleSku = $stokForecasting->sortByDesc('barang_keluar')->first();
    $histActualKeluar = array_slice($chartStokForecastData['actual_keluar'] ?? [], 0, count($labels));
@endphp
<div class="modal fade" id="modalRumusPeramalanStok" tabindex="-1" aria-labelledby="modalRumusPeramalanStokLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 0.875rem;">
            <div class="modal-header border-bottom py-3 px-4" style="background: linear-gradient(135deg, #26476f 0%, #1f3a5c 100%); color: #ffffff;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-square-root-variable fa-lg"></i>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="modalRumusPeramalanStokLabel">Info Rumus Peramalan Stok</h5>
                        <div style="font-size: 0.72rem; opacity: 0.85;">
                            Periode Aktif: <strong>{{ $namaBulanIni }}</strong> &bull; Rentang: <strong>{{ $dariMonthValue }} s.d. {{ $sampaiMonthValue }}</strong> &bull; Horizon: <strong>{{ $forecastHorizon }} Bulan</strong>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                {{-- Ringkasan Dinamis Filter --}}
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Total SKU Aktif</div>
                            <div class="fw-bold text-dark fs-6">{{ number_format($stokForecastingSummary['total_sku']) }} SKU</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Barang Keluar ({{ $namaBulanIni }})</div>
                            <div class="fw-bold text-primary fs-6">{{ number_format($stokForecastingSummary['total_barang_keluar'], 0, ',', '.') }} unit</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Peramalan Kebutuhan</div>
                            <div class="fw-bold fs-6" style="color: #6d28d9;">{{ number_format($stokForecastingSummary['total_prediksi_kebutuhan'], 0, ',', '.') }} unit</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Rekomendasi Restock</div>
                            <div class="fw-bold text-danger fs-6">+{{ number_format($stokForecastingSummary['total_rekomendasi_unit'], 0, ',', '.') }} unit</div>
                        </div>
                    </div>
                </div>

                {{-- Bagian 1: Rumus Per Produk (SKU) --}}
                <div class="mb-4">
                    <h6 class="fw-bold text-dark mb-2">
                        <span class="badge bg-primary me-1">1</span> Rumus Peramalan Stok Per Produk (Tabel Matriks)
                    </h6>
                    <div class="p-3 rounded-3 border bg-light-subtle" style="font-size: 0.82rem;">
                        <ul class="mb-2 ps-3">
                            <li class="mb-1">
                                <strong>Laju Harian</strong> = <code>Qty Terjual 30 Hari / 30</code>
                            </li>
                            <li class="mb-1">
                                <strong>Peramalan Kebutuhan (30H + Buffer 5%)</strong> = <code>ceil(max(Qty 30H, Laju Harian &times; 30) &times; 1,05)</code>
                            </li>
                            <li class="mb-1">
                                <strong>Estimasi Habis (Runway Days)</strong> = <code>floor(Stok Akhir / Laju Harian)</code>
                                <span class="text-muted">(0 jika stok &le; 0; &infin; jika laju = 0)</span>
                            </li>
                            <li class="mb-1">
                                <strong>Status Prediktif</strong>:
                                <span class="badge bg-danger-subtle text-danger">Kritis (&le; 7 hari)</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Perlu Restock (8&ndash;14 hari / &le; Stok Min)</span>
                                <span class="badge bg-success-subtle text-success">Aman (15&ndash;45 hari)</span>
                                <span class="badge bg-info-subtle text-info">Surplus (&gt; 45 hari)</span>
                            </li>
                            <li>
                                <strong>Rekomendasi Restock</strong> = <code>max(0, max(Stok Minimal, Peramalan Kebutuhan) - Stok Akhir)</code>
                            </li>
                        </ul>

                        @if($sampleSku)
                            <div class="mt-2 p-2.5 rounded-2 bg-white border">
                                <div class="fw-semibold text-primary mb-1" style="font-size: 0.78rem;">
                                    <i class="fas fa-calculator me-1"></i>Simulasi Data Filter Aktif &mdash; {{ $sampleSku->kode_produk }} ({{ $sampleSku->nama_produk }})
                                </div>
                                <div class="text-muted" style="font-size: 0.76rem;">
                                    Data: Terjual 30H = <strong>{{ number_format($sampleSku->qty_terjual_30d, 0, ',', '.') }} {{ $sampleSku->satuan }}</strong>,
                                    Stok Akhir = <strong>{{ number_format($sampleSku->stok_akhir, 0, ',', '.') }} {{ $sampleSku->satuan }}</strong>,
                                    Stok Min = <strong>{{ number_format($sampleSku->stok_minimal, 0, ',', '.') }} {{ $sampleSku->satuan }}</strong>
                                    <br>
                                    &bull; Laju Harian = {{ number_format($sampleSku->qty_terjual_30d, 0, ',', '.') }} / 30 = <strong>{{ number_format($sampleSku->laju_harian, 2, ',', '.') }} /hari</strong><br>
                                    &bull; Peramalan Kebutuhan = ceil({{ number_format($sampleSku->qty_terjual_30d, 0, ',', '.') }} &times; 1,05) = <strong style="color: #6d28d9;">{{ number_format($sampleSku->prediksi_kebutuhan, 0, ',', '.') }} {{ $sampleSku->satuan }}</strong><br>
                                    &bull; Estimasi Habis = floor({{ number_format($sampleSku->stok_akhir, 0, ',', '.') }} / {{ number_format($sampleSku->laju_harian, 2, ',', '.') }}) = <strong>~{{ $sampleSku->runway_days }} Hari</strong> ({{ $sampleSku->status_label }})<br>
                                    &bull; Rekomendasi Restock = max(0, {{ number_format(max($sampleSku->stok_minimal, $sampleSku->prediksi_kebutuhan), 0, ',', '.') }} - {{ number_format($sampleSku->stok_akhir, 0, ',', '.') }}) = <strong class="text-danger">+{{ number_format($sampleSku->rekomendasi_restock, 0, ',', '.') }} {{ $sampleSku->satuan }}</strong>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Bagian 2: Rumus Holt's DES --}}
                <div>
                    <h6 class="fw-bold text-dark mb-2">
                        <span class="badge bg-primary me-1">2</span> Rumus Grafik Peramalan Agregat (Holt's Double Exponential Smoothing)
                    </h6>
                    <div class="p-3 rounded-3 border bg-light-subtle" style="font-size: 0.82rem;">
                        <p class="mb-2">
                            Digunakan untuk meramalkan tren bulanan <strong>Barang Keluar (Unit)</strong> &amp; <strong>Stok Akhir (Unit)</strong> dengan parameter
                            <code>&alpha; = 0,45</code> (level), <code>&beta; = 0,25</code> (trend), dan <code>&phi; = 0,90</code> (<em>damping factor</em>):
                        </p>
                        <ul class="mb-2 ps-3">
                            <li class="mb-1"><strong>Inisialisasi</strong>: <code>L<sub>0</sub> = Y<sub>0</sub></code>, <code>T<sub>0</sub> = (Y<sub>min(3, n-1)</sub> - Y<sub>0</sub>) / max(1, min(3, n-1))</code></li>
                            <li class="mb-1"><strong>Pembaruan Level</strong>: <code>L<sub>t</sub> = &alpha;&middot;Y<sub>t</sub> + (1 - &alpha;)&middot;(L<sub>t-1</sub> + T<sub>t-1</sub>)</code></li>
                            <li class="mb-1"><strong>Pembaruan Tren</strong>: <code>T<sub>t</sub> = &beta;&middot;(L<sub>t</sub> - L<sub>t-1</sub>) + (1 - &beta;)&middot;T<sub>t-1</sub></code></li>
                            <li class="mb-1"><strong>Proyeksi h Bulan ke Depan</strong>: <code>&#374;<sub>n-1+h</sub> = max(0, L<sub>n-1</sub> + (&Sigma;<sub>i=1..h</sub> &phi;<sup>i</sup>)&middot;T<sub>n-1</sub>)</code></li>
                            <li><strong>Akurasi</strong>: <code>Akurasi = max(50, min(99,5, 100 - MAPE))</code></li>
                        </ul>

                        <div class="mt-2 p-2.5 rounded-2 bg-white border" style="font-size: 0.76rem;">
                            <div class="fw-semibold text-primary mb-1">
                                <i class="fas fa-chart-line me-1"></i>Hasil Evaluasi Filter Aktif ({{ count($labels) }} Bulan: {{ implode(', ', $labels) }})
                            </div>
                            <div class="text-muted">
                                &bull; Deret Aktual Barang Keluar: <strong>{{ implode(' → ', array_map(fn ($v) => number_format((int) $v, 0, ',', '.'), $histActualKeluar)) }} unit</strong><br>
                                &bull; MAPE: <strong>{{ number_format($chartStokForecastData['mape'], 1) }}%</strong> &bull;
                                Akurasi Model: <strong class="text-success">{{ number_format($chartStokForecastData['accuracy'], 1) }}%</strong><br>
                                &bull; Proyeksi Bulan Depan ({{ $forecastSummary['next_month_label'] }}): <strong class="text-primary">{{ number_format($chartStokForecastData['next_keluar'], 0, ',', '.') }} unit</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top py-2.5 px-4">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL INFO RUMUS FORECASTING KEUANGAN (DINAMIS SESUAI FILTER) --}}
<div class="modal fade" id="modalRumusForecastKeuangan" tabindex="-1" aria-labelledby="modalRumusForecastKeuanganLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 0.875rem;">
            <div class="modal-header border-bottom py-3 px-4" style="background: linear-gradient(135deg, #26476f 0%, #1f3a5c 100%); color: #ffffff;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-chart-line fa-lg"></i>
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0 text-white" id="modalRumusForecastKeuanganLabel">Info Rumus Forecasting Keuangan (Holt's DES)</h5>
                        <div style="font-size: 0.72rem; opacity: 0.85;">
                            Periode Aktif: <strong>{{ $namaBulanIni }}</strong> &bull; Historis: <strong>{{ $dariMonthValue }} s.d. {{ $sampaiMonthValue }} ({{ count($labels) }} bln)</strong> &bull; Horizon: <strong>+{{ $forecastHorizon }} Bulan</strong>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                {{-- Ringkasan Dinamis --}}
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Akurasi Model</div>
                            <div class="fw-bold text-success fs-6">{{ number_format($forecastSummary['accuracy'], 1) }}%</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">MAPE Historis</div>
                            <div class="fw-bold text-dark fs-6">{{ number_format($forecastSummary['mape'], 1) }}%</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Target Omzet ({{ $forecastSummary['next_month_label'] }})</div>
                            <div class="fw-bold text-primary" style="font-size: 0.85rem;">Rp {{ number_format($forecastSummary['next_omzet'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 0.68rem;">Momentum Tren</div>
                            <div class="fw-bold {{ $forecastSummary['growth_rate'] >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 0.85rem;">
                                {{ ucfirst($forecastSummary['trend_direction']) }} ({{ $forecastSummary['growth_rate'] >= 0 ? '+' : '' }}{{ $forecastSummary['growth_rate'] }}%/bln)
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bagian 1: Holt's Double Exponential Smoothing --}}
                <div class="mb-3">
                    <h6 class="fw-bold text-dark mb-2">
                        <span class="badge bg-primary me-1">1</span> Holt's Double Exponential Smoothing (Damped Trend)
                    </h6>
                    <div class="p-3 rounded-3 border bg-light-subtle" style="font-size: 0.82rem;">
                        <p class="mb-2">
                            Setiap metrik diproyeksikan secara independen dari deret waktu historis menggunakan parameter:
                            <br>&bull; <strong>Omzet Kotor &amp; Penghasilan Bersih</strong>: <code>&alpha; = 0,45</code>, <code>&beta; = 0,25</code>, <code>&phi; = 0,90</code>
                            <br>&bull; <strong>Belanja Bahan (HPP) &amp; Biaya Bisnis/Ads</strong>: <code>&alpha; = 0,40</code>, <code>&beta; = 0,20</code>, <code>&phi; = 0,90</code>
                        </p>
                        <ul class="mb-0 ps-3">
                            <li class="mb-1"><strong>Inisialisasi</strong>: <code>L<sub>0</sub> = Y<sub>0</sub></code>, <code>T<sub>0</sub> = (Y<sub>min(3, n-1)</sub> - Y<sub>0</sub>) / max(1, min(3, n-1))</code></li>
                            <li class="mb-1"><strong>Pembaruan Level</strong>: <code>L<sub>t</sub> = &alpha;&middot;Y<sub>t</sub> + (1 - &alpha;)&middot;(L<sub>t-1</sub> + T<sub>t-1</sub>)</code></li>
                            <li class="mb-1"><strong>Pembaruan Tren</strong>: <code>T<sub>t</sub> = &beta;&middot;(L<sub>t</sub> - L<sub>t-1</sub>) + (1 - &beta;)&middot;T<sub>t-1</sub></code></li>
                            <li><strong>Proyeksi h Bulan ke Depan</strong>: <code>&#374;<sub>n-1+h</sub> = max(0, L<sub>n-1</sub> + (&Sigma;<sub>i=1..h</sub> &phi;<sup>i</sup>)&middot;T<sub>n-1</sub>)</code></li>
                        </ul>
                    </div>
                </div>

                {{-- Bagian 2: 90% CI, Laba Bersih & Margin --}}
                <div class="mb-3">
                    <h6 class="fw-bold text-dark mb-2">
                        <span class="badge bg-primary me-1">2</span> Confidence Interval 90%, Proyeksi Laba &amp; Margin
                    </h6>
                    <div class="p-3 rounded-3 border bg-light-subtle" style="font-size: 0.82rem;">
                        <ul class="mb-0 ps-3">
                            <li class="mb-1">
                                <strong>Rentang Kepercayaan (90% CI)</strong>:
                                <code>Margin<sub>h</sub> = min(0,25 &times; &#374;<sub>h</sub>, 1,645 &times; RMSE &times; &radic;h)</code>
                                &rarr; <code>[max(0, &#374;<sub>h</sub> - Margin<sub>h</sub>), &#374;<sub>h</sub> + Margin<sub>h</sub>]</code>
                            </li>
                            <li class="mb-1">
                                <strong>Prediksi Laba Bersih<sub>h</sub></strong> =
                                <code>Prediksi Penghasilan Bersih<sub>h</sub> - Est. Belanja Bahan<sub>h</sub> - Est. Biaya Bisnis<sub>h</sub></code>
                            </li>
                            <li class="mb-1">
                                <strong>Est. Margin<sub>h</sub></strong> =
                                <code>(Prediksi Laba Bersih<sub>h</sub> / Prediksi Omzet Kotor<sub>h</sub>) &times; 100%</code>
                            </li>
                            <li>
                                <strong>Akurasi Model</strong> = <code>max(50, min(99,5, 100 - MAPE))</code>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Bagian 3: Simulasi Dinamis Filter Aktif --}}
                <div class="p-3 rounded-3 bg-white border" style="font-size: 0.78rem;">
                    <div class="fw-semibold text-primary mb-1">
                        <i class="fas fa-calculator me-1"></i>Simulasi Data Filter Aktif ({{ count($labels) }} Bulan Historis &rarr; {{ $forecastSummary['next_month_label'] }})
                    </div>
                    <div class="text-muted">
                        &bull; <strong>Deret Aktual Omzet</strong> ({{ implode(', ', $labels) }}):
                        <br>&nbsp;&nbsp;<code>{{ implode(' → ', array_map(fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.'), $dataPenjualan)) }}</code>
                        <br>&bull; <strong>Proyeksi {{ $forecastSummary['next_month_label'] }} (h=1)</strong>:
                        <br>&nbsp;&nbsp;&ndash; Prediksi Omzet Kotor = <strong>Rp {{ number_format($forecastSummary['next_omzet'], 0, ',', '.') }}</strong>
                        (90% CI: Rp {{ number_format($forecastTable[0]['omzet_min'] ?? 0, 0, ',', '.') }} &ndash; Rp {{ number_format($forecastTable[0]['omzet_max'] ?? 0, 0, ',', '.') }})
                        <br>&nbsp;&nbsp;&ndash; Prediksi Laba Bersih = Rp {{ number_format($forecastSummary['next_bersih'], 0, ',', '.') }}
                        &minus; Rp {{ number_format($forecastSummary['next_pembelian'], 0, ',', '.') }}
                        &minus; Rp {{ number_format($forecastSummary['next_pengeluaran'], 0, ',', '.') }}
                        = <strong class="{{ $forecastSummary['next_laba'] >= 0 ? 'text-success' : 'text-danger' }}">Rp {{ number_format($forecastSummary['next_laba'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top py-2.5 px-4">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // =========================================================================
    // 1. FILTER FITUR PER TAB
    // =========================================================================
    // Custom Interactive Month-Year Picker (Sleek, User-Friendly & Localized)
    const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const monthNamesFull = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function initMonthPicker(prefix, initialYear, initialMonth) {
        let currentYear = parseInt(initialYear, 10);
        let selectedYear = parseInt(initialYear, 10);
        let selectedMonth = parseInt(initialMonth, 10);

        const container = document.getElementById(`picker_${prefix}_container`);
        const trigger = document.getElementById(`btn_${prefix}_trigger`);
        const dropdown = document.getElementById(`dropdown_${prefix}_months`);
        const yearLabel = document.getElementById(`lbl_${prefix}_year`);
        const displayLabel = document.getElementById(`label_${prefix}_display`);
        const hiddenInput = document.getElementById(`val_${prefix}_bulan`);
        const grid = document.getElementById(`grid_${prefix}_months`);

        if (!container || !trigger || !dropdown || !grid) return;

        function renderGrid() {
            if (yearLabel) yearLabel.textContent = currentYear;
            grid.innerHTML = '';
            for (let m = 1; m <= 12; m++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-month-cell' + (currentYear === selectedYear && m === selectedMonth ? ' active' : '');
                btn.textContent = monthNamesShort[m - 1];
                btn.dataset.month = m;
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectedMonth = m;
                    selectedYear = currentYear;
                    const paddedM = String(m).padStart(2, '0');
                    if (hiddenInput) hiddenInput.value = `${selectedYear}-${paddedM}`;
                    if (displayLabel) displayLabel.textContent = `${monthNamesFull[m - 1]} ${selectedYear}`;
                    closeAllDropdowns();
                });
                grid.appendChild(btn);
            }
        }

        renderGrid();

        document.getElementById(`btn_${prefix}_prev_year`)?.addEventListener('click', function (e) {
            e.stopPropagation();
            currentYear--;
            renderGrid();
        });

        document.getElementById(`btn_${prefix}_next_year`)?.addEventListener('click', function (e) {
            e.stopPropagation();
            currentYear++;
            renderGrid();
        });

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = dropdown.classList.contains('d-none');
            closeAllDropdowns();
            if (isHidden) {
                dropdown.classList.remove('d-none');
                trigger.classList.add('active');
            }
        });
    }

    function closeAllDropdowns() {
        document.querySelectorAll('.month-picker-dropdown').forEach(d => d.classList.add('d-none'));
        document.querySelectorAll('.month-picker-trigger').forEach(t => t.classList.remove('active'));
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.custom-month-picker')) {
            closeAllDropdowns();
        }
    });

    initMonthPicker('dari', {{ $dariTahun }}, {{ $dariBulan }});
    initMonthPicker('sampai', {{ $sampaiTahun }}, {{ $sampaiBulan }});

    // Handler Filter Fitur Tab 2: Channel Marketplace & Search Top Produk
    let currentMpChannel = 'all';

    function applyTopProdukFilter() {
        const q = (searchTopProduk ? searchTopProduk.value : '').toLowerCase().trim();
        let visibleCount = 0;
        document.querySelectorAll('.top-produk-row').forEach(row => {
            const name = row.dataset.topProdukName || '';
            const channels = (row.dataset.channels || '').split(',');
            const matchChannel = (currentMpChannel === 'all' || channels.includes(currentMpChannel));
            const matchSearch = (!q || name.includes(q));
            const show = matchChannel && matchSearch;
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });
        const emptyEl = document.getElementById('emptyTopProdukRow');
        if (emptyEl) {
            emptyEl.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    function updateMarketplaceChart(ch) {
        if (!chartInstances.mp || !CHANNEL_STATS.length) return;
        if (ch === 'all') {
            chartInstances.mp.data.labels = CHANNEL_STATS.map(c => c.label);
            chartInstances.mp.data.datasets[0].data = CHANNEL_STATS.map(c => c.omzet);
            chartInstances.mp.data.datasets[1].data = CHANNEL_STATS.map(c => c.bersih);
            chartInstances.mp.data.datasets[2].data = CHANNEL_STATS.map(c => c.forecast_next);
        } else {
            const filtered = CHANNEL_STATS.filter(c => c.channel_key === ch);
            chartInstances.mp.data.labels = filtered.map(c => c.label);
            chartInstances.mp.data.datasets[0].data = filtered.map(c => c.omzet);
            chartInstances.mp.data.datasets[1].data = filtered.map(c => c.bersih);
            chartInstances.mp.data.datasets[2].data = filtered.map(c => c.forecast_next);
        }
        chartInstances.mp.update();
    }

    document.querySelectorAll('[data-mp-channel]').forEach(btn => {
        btn.addEventListener('click', function () {
            const ch = this.dataset.mpChannel;
            currentMpChannel = ch;
            document.querySelectorAll('[data-mp-channel]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            document.querySelectorAll('.channel-card-col').forEach(card => {
                if (ch === 'all' || card.dataset.channelCard === ch) {
                    card.style.display = '';
                    card.style.opacity = '1';
                } else {
                    card.style.display = 'none';
                }
            });

            updateMarketplaceChart(ch);
            applyTopProdukFilter();
        });
    });

    const searchTopProduk = document.getElementById('searchTopProduk');
    if (searchTopProduk) {
        searchTopProduk.addEventListener('input', applyTopProdukFilter);
    }

    // Handler Filter Fitur Tab 3: Alokasi Biaya & Operasional
    const totalBahanVal = {{ (float) $totalPembelian }};
    const totalBiayaVal = {{ (float) $totalPengeluaran }};
    const totalPriveVal = {{ (float) ($totalPriveBulanIni + $totalKasbonBulanIni) }};
    const totalSemuaVal = totalBahanVal + totalBiayaVal;

    document.querySelectorAll('[data-filter-operasional]').forEach(btn => {
        btn.addEventListener('click', function () {
            const alokasi = this.dataset.filterOperasional;
            document.querySelectorAll('[data-filter-operasional]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            document.querySelectorAll('.alokasi-col').forEach(el => {
                if (alokasi === 'all') {
                    el.style.display = '';
                } else {
                    const types = (el.dataset.alokasi || '').split(' ');
                    el.style.display = types.includes(alokasi) ? '' : 'none';
                }
            });

            const lblWrap = document.getElementById('lblKasKeluarWrap');
            if (lblWrap) {
                if (alokasi === 'bahan') {
                    lblWrap.innerHTML = 'Total Belanja Bahan (HPP): <strong class="text-info">' + formatRupiah(totalBahanVal) + '</strong>';
                } else if (alokasi === 'biaya') {
                    lblWrap.innerHTML = 'Total Biaya Operasional & Ads: <strong class="text-warning">' + formatRupiah(totalBiayaVal) + '</strong>';
                } else if (alokasi === 'prive') {
                    lblWrap.innerHTML = 'Total Prive & Kasbon: <strong class="text-danger">' + formatRupiah(totalPriveVal) + '</strong>';
                } else {
                    lblWrap.innerHTML = 'Total Kas Keluar ({{ $namaBulanIni }}): <strong class="text-danger">' + formatRupiah(totalSemuaVal) + '</strong>';
                }
            }

            if (chartInstances.pengeluaran) {
                if (alokasi === 'bahan') {
                    chartInstances.pengeluaran.setDatasetVisibility(0, true);
                    chartInstances.pengeluaran.setDatasetVisibility(1, false);
                } else if (alokasi === 'biaya') {
                    chartInstances.pengeluaran.setDatasetVisibility(0, false);
                    chartInstances.pengeluaran.setDatasetVisibility(1, true);
                } else {
                    chartInstances.pengeluaran.setDatasetVisibility(0, true);
                    chartInstances.pengeluaran.setDatasetVisibility(1, true);
                }
                chartInstances.pengeluaran.update();
            }
        });
    });

    // Handler Filter Fitur Tab 4: Status Kebutuhan Stok (Kritis, Restock, Aman) & Search SKU
    let currentStokStatus = 'all';
    let currentStokSearch = '';

    function applyStokForecastingFilter() {
        let visibleCount = 0;
        document.querySelectorAll('.stok-forecast-row').forEach(row => {
            const status = row.dataset.stokStatus || '';
            const name   = row.dataset.namaProduk || '';
            const code   = row.dataset.kodeProduk || '';

            const matchStatus = (currentStokStatus === 'all' || status === currentStokStatus);
            const matchSearch = (!currentStokSearch || name.includes(currentStokSearch) || code.includes(currentStokSearch));
            const show = matchStatus && matchSearch;
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });
        const emptyEl = document.getElementById('emptyStokRow');
        if (emptyEl) {
            emptyEl.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    document.querySelectorAll('[data-filter-status]').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-filter-status]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentStokStatus = this.dataset.filterStatus;
            applyStokForecastingFilter();
        });
    });

    document.querySelectorAll('[data-stok-trigger]').forEach(card => {
        card.addEventListener('click', function () {
            const trigger = this.dataset.stokTrigger;
            const targetBtn = document.querySelector(`[data-filter-status="${trigger}"]`);
            if (targetBtn) {
                targetBtn.click();
            }
        });
    });

    const searchStok = document.getElementById('searchStokForecasting');
    if (searchStok) {
        searchStok.addEventListener('input', function () {
            currentStokSearch = this.value.toLowerCase().trim();
            applyStokForecastingFilter();
        });
    }

    // Handler Filter Fitur Tab 5: Channel Pesanan Marketplace Terbaru
    document.querySelectorAll('[data-filter-trx-channel]').forEach(btn => {
        btn.addEventListener('click', function () {
            const ch = this.dataset.filterTrxChannel;
            document.querySelectorAll('[data-filter-trx-channel]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            let visibleCount = 0;
            document.querySelectorAll('.trx-penjualan-row').forEach(row => {
                const rowCh = row.dataset.trxChannel || '';
                const show = (ch === 'all' || rowCh === ch);
                row.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            const emptyTrx = document.getElementById('emptyTrxRow');
            if (emptyTrx) {
                emptyTrx.style.display = visibleCount === 0 ? '' : 'none';
            }
        });
    });

    // Global Defaults untuk Chart.js agar tipografi & warna seragam profesional
    if (window.Chart) {
        Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
        Chart.defaults.color = '#64748b';
    }

    const FC_DATA         = @json($chartForecastData);
    const HIST_LABELS     = @json($labels);
    const CHANNEL_STATS   = @json(array_values($channelStats));
    const KATEGORI_LABELS = @json($kategoriLabels);
    const KATEGORI_COUNTS = @json($kategoriCounts);
    const BIAYA_LABELS    = @json($pengeluaranPerKategori->pluck('kategori_label')->values());
    const BIAYA_VALUES    = @json($pengeluaranPerKategori->pluck('total_jumlah')->values());

    function formatRupiah(angka) {
        if (angka === null || angka === undefined) return '-';
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(angka));
    }

    function shortRupiah(value) {
        const abs = Math.abs(value);
        if (abs >= 1000000) {
            return (value < 0 ? '-Rp ' : 'Rp ') + (abs / 1000000).toFixed(1).replace('.', ',') + ' jt';
        }
        if (abs >= 1000) {
            return (value < 0 ? '-Rp ' : 'Rp ') + (abs / 1000).toFixed(0) + ' rb';
        }
        return 'Rp ' + value;
    }

    const commonTooltip = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#e2e8f0',
        borderColor: 'rgba(255, 255, 255, 0.1)',
        borderWidth: 1,
        padding: 12,
        cornerRadius: 8,
        boxPadding: 6,
        usePointStyle: true,
        titleFont: { size: 12, weight: '700' },
        bodyFont: { size: 11.5, weight: '500' },
    };

    const chartInstances = {};

    // =========================================================================
    // PLUGIN KHUSUS: ZONA SHADING FORECASTING & GARIS PEMBATAS AKTUAL VS PREDIKSI
    // =========================================================================
    const forecastZonePlugin = {
        id: 'forecastZonePlugin',
        beforeDraw(chart) {
            const { ctx, chartArea, scales } = chart;
            if (!chartArea || !scales.x || !FC_DATA) return;

            // Titik sambung historis ke forecast ditentukan dinamis sesuai jumlah data historis
            const splitIndex = Math.max(0, (FC_DATA.hist_count || 12) - 1);
            const xSplit = scales.x.getPixelForValue(splitIndex);
            if (!xSplit || xSplit >= chartArea.right) return;

            ctx.save();
            // Area latar belakang lembut untuk Zona Forecast
            const grad = ctx.createLinearGradient(xSplit, chartArea.top, chartArea.right, chartArea.top);
            grad.addColorStop(0, 'rgba(99, 102, 241, 0.04)');
            grad.addColorStop(1, 'rgba(16, 185, 129, 0.07)');
            ctx.fillStyle = grad;
            ctx.fillRect(xSplit, chartArea.top, chartArea.right - xSplit, chartArea.bottom - chartArea.top);

            // Garis vertikal putus-putus pembatas Aktual vs Forecast
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = 'rgba(79, 70, 229, 0.45)';
            ctx.moveTo(xSplit, chartArea.top);
            ctx.lineTo(xSplit, chartArea.bottom);
            ctx.stroke();

            // Label badge di sudut atas zona forecast
            const labelText = 'ZONA PROYEKSI AI';
            ctx.font = "700 10px 'Inter', sans-serif";
            const textWidth = ctx.measureText(labelText).width;
            const badgeX = Math.min(xSplit + 10, chartArea.right - textWidth - 18);
            const badgeY = chartArea.top + 8;

            ctx.fillStyle = 'rgba(79, 70, 229, 0.12)';
            ctx.beginPath();
            ctx.roundRect(badgeX, badgeY, textWidth + 14, 20, 4);
            ctx.fill();

            ctx.fillStyle = '#4338ca';
            ctx.fillText(labelText, badgeX + 7, badgeY + 13.5);
            ctx.restore();
        }
    };

    // =========================================================================
    // 1. CHART UTAMA: TREN KEUANGAN 12 BULAN + FORECASTING (HOLT'S SMOOTHING)
    // =========================================================================
    const elForecast = document.getElementById('chartTrenForecast');
    if (elForecast && FC_DATA) {
        const ctxFc = elForecast.getContext('2d');
        const omzetGrad = ctxFc.createLinearGradient(0, 0, 0, 320);
        omzetGrad.addColorStop(0, 'rgba(16, 185, 129, 0.20)');
        omzetGrad.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

        chartInstances.forecast = new Chart(ctxFc, {
            type: 'line',
            plugins: [forecastZonePlugin],
            data: {
                labels: FC_DATA.labels,
                datasets: [
                    {
                        label: 'Omzet Penjualan MP (Aktual)',
                        data: FC_DATA.actual_omzet,
                        borderColor: '#10b981',
                        backgroundColor: omzetGrad,
                        borderWidth: 2.75,
                        tension: 0.35,
                        fill: true,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Forecast Omzet MP (Prediksi)',
                        data: FC_DATA.pred_omzet,
                        borderColor: '#059669',
                        backgroundColor: '#059669',
                        borderDash: [6, 4],
                        borderWidth: 2.75,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        pointStyle: 'rectRot',
                        pointBackgroundColor: '#059669',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                    },
                    {
                        label: 'Rentang Optimis (90% CI)',
                        data: FC_DATA.pred_omzet_upper,
                        borderColor: 'rgba(16, 185, 129, 0.30)',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        borderDash: [2, 2],
                        borderWidth: 1,
                        pointRadius: 0,
                        pointHoverRadius: 0,
                        fill: '+1',
                        tension: 0.35,
                    },
                    {
                        label: 'Rentang Konservatif (90% CI)',
                        data: FC_DATA.pred_omzet_lower,
                        borderColor: 'rgba(16, 185, 129, 0.30)',
                        borderDash: [2, 2],
                        borderWidth: 1,
                        pointRadius: 0,
                        pointHoverRadius: 0,
                        fill: false,
                        tension: 0.35,
                    },
                    {
                        label: 'Laba Bersih Bisnis (Aktual)',
                        data: FC_DATA.actual_laba,
                        borderColor: '#4f46e5',
                        backgroundColor: '#4f46e5',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 3.5,
                        pointHoverRadius: 5.5,
                        pointBackgroundColor: '#4f46e5',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Forecast Laba Bersih (Prediksi)',
                        data: FC_DATA.pred_laba,
                        borderColor: '#4338ca',
                        backgroundColor: '#4338ca',
                        borderDash: [6, 4],
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        pointStyle: 'rectRot',
                        pointBackgroundColor: '#4338ca',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                    },
                    {
                        label: 'Belanja Bahan HPP (Aktual)',
                        data: FC_DATA.actual_pembelian,
                        borderColor: '#0284c7',
                        backgroundColor: '#0284c7',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 3,
                        hidden: true,
                    },
                    {
                        label: 'Forecast Belanja Bahan (Prediksi)',
                        data: FC_DATA.pred_pembelian,
                        borderColor: '#0284c7',
                        backgroundColor: '#0284c7',
                        borderDash: [6, 4],
                        borderWidth: 2,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 4,
                        pointStyle: 'rectRot',
                        hidden: true,
                    },
                    {
                        label: 'Biaya Operasional & Ads (Aktual)',
                        data: FC_DATA.actual_pengeluaran,
                        borderColor: '#f59e0b',
                        backgroundColor: '#f59e0b',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 3,
                        hidden: true,
                    },
                    {
                        label: 'Forecast Biaya & Ads (Prediksi)',
                        data: FC_DATA.pred_pengeluaran,
                        borderColor: '#f59e0b',
                        backgroundColor: '#f59e0b',
                        borderDash: [6, 4],
                        borderWidth: 2,
                        tension: 0.35,
                        fill: false,
                        pointRadius: 4,
                        pointStyle: 'rectRot',
                        hidden: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 9,
                            boxHeight: 9,
                            padding: 16,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: { size: 11, weight: '600' },
                            color: '#334155',
                            // Sembunyikan batas bawah CI dari legend agar tidak menduplikasi label
                            filter: function (item) {
                                return item.datasetIndex !== 3;
                            }
                        },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: function (ctx) {
                                if (ctx.parsed.y === null) return null;
                                return ctx.dataset.label + ': ' + formatRupiah(ctx.parsed.y);
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10, weight: '500' }, color: '#64748b', autoSkip: true, maxRotation: 45, minRotation: 0 },
                    },
                    y: {
                        grid: { color: 'rgba(15, 23, 42, 0.05)', drawBorder: false },
                        ticks: { font: { size: 10.5 }, color: '#64748b', maxTicksLimit: 7, callback: shortRupiah },
                    },
                },
            },
        });

        document.querySelectorAll('[data-chart-mode]').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-chart-mode]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                const mode = this.getAttribute('data-chart-mode');
                const chart = chartInstances.forecast;
                if (!chart) return;

                if (mode === 'omzet') {
                    [0, 1, 2, 3].forEach(i => chart.setDatasetVisibility(i, true));
                    [4, 5, 6, 7, 8, 9].forEach(i => chart.setDatasetVisibility(i, false));
                } else if (mode === 'lengkap') {
                    [0, 1, 2, 3, 4, 5, 6, 7, 8, 9].forEach(i => chart.setDatasetVisibility(i, true));
                } else {
                    [0, 1, 4, 5].forEach(i => chart.setDatasetVisibility(i, true));
                    [2, 3, 6, 7, 8, 9].forEach(i => chart.setDatasetVisibility(i, false));
                }
                chart.update();
            });
        });
    }

    // =========================================================================
    // 2. CHART 3 MARKETPLACE: OMZET AKTUAL, PENGHASILAN BERSIH & FORECAST
    // =========================================================================
    const elMp = document.getElementById('chartMarketplace');
    if (elMp && CHANNEL_STATS.length) {
        chartInstances.mp = new Chart(elMp.getContext('2d'), {
            type: 'bar',
            data: {
                labels: CHANNEL_STATS.map(c => c.label),
                datasets: [
                    {
                        label: 'Omzet Kotor',
                        data: CHANNEL_STATS.map(c => c.omzet),
                        backgroundColor: '#26476f',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Penghasilan Bersih',
                        data: CHANNEL_STATS.map(c => c.bersih),
                        backgroundColor: '#10b981',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Forecast Bulan Depan',
                        data: CHANNEL_STATS.map(c => c.forecast_next),
                        backgroundColor: '#7c3aed',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 11, weight: '600' }, color: '#334155' },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: { label: ctx => ctx.dataset.label + ': ' + formatRupiah(ctx.parsed.y) },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#334155' } },
                    y: { beginAtZero: true, grid: { color: 'rgba(15, 23, 42, 0.05)' }, ticks: { font: { size: 10 }, callback: shortRupiah } },
                },
            },
        });
    }

    // =========================================================================
    // 3. CHART TREN PENGELUARAN TOKO (MODAL BAHAN VS OPERASIONAL & ADS)
    // =========================================================================
    const elPengeluaran = document.getElementById('chartTrenPengeluaran');
    if (elPengeluaran) {
        chartInstances.pengeluaran = new Chart(elPengeluaran.getContext('2d'), {
            type: 'bar',
            data: {
                labels: HIST_LABELS,
                datasets: [
                    {
                        label: 'Modal Belanja Bahan & Jasa',
                        data: @json($dataPembelian),
                        backgroundColor: '#0284c7',
                        borderRadius: 4,
                        maxBarThickness: 22,
                    },
                    {
                        label: 'Biaya Operasional & Ads',
                        data: @json($dataPengeluaran),
                        backgroundColor: '#f59e0b',
                        borderRadius: 4,
                        maxBarThickness: 22,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 11, weight: '600' }, color: '#334155' },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ' + formatRupiah(ctx.parsed.y);
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10 }, autoSkip: true, maxRotation: 25, minRotation: 0 } },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(15, 23, 42, 0.05)' },
                        ticks: { font: { size: 10 }, callback: shortRupiah },
                    },
                },
            },
        });
    }

    // =========================================================================
    // 4. CHART KOMPOSISI ARUS KAS, MODAL PEMILIK, PRIVE & KASBON
    // =========================================================================
    const elKas = document.getElementById('chartArusKasModal');
    if (elKas) {
        chartInstances.kas = new Chart(elKas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Penghasilan MP', 'Belanja Bahan', 'Biaya & Ads', 'Modal Owner', 'Prive Owner', 'Kasbon Aktif'],
                datasets: [{
                    label: 'Nominal (Rp)',
                    data: [
                        {{ (float) $pendapatanEfektif }},
                        {{ (float) $totalPembelian }},
                        {{ (float) $totalPengeluaran }},
                        {{ (float) $totalModalDisetor }},
                        {{ (float) $totalPriveBulanIni }},
                        {{ (float) $totalKasbonAktif }},
                    ],
                    backgroundColor: ['#10b981', '#0284c7', '#f59e0b', '#4f46e5', '#ec4899', '#ef4444'],
                    borderRadius: 6,
                    maxBarThickness: 24,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: { label: ctx => formatRupiah(ctx.parsed.x) },
                    },
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: 'rgba(15, 23, 42, 0.05)' }, ticks: { font: { size: 10 }, callback: shortRupiah } },
                    y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#334155' } },
                },
            },
        });
    }

    // =========================================================================
    // 5. CHART DISTRIBUSI BIAYA OPERASIONAL & ADS PER KATEGORI (LEGEND SAMPING)
    // =========================================================================
    const elBiaya = document.getElementById('chartBiayaKategori');
    if (elBiaya) {
        chartInstances.biaya = new Chart(elBiaya.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: BIAYA_LABELS.length ? BIAYA_LABELS : ['Belum Ada Biaya'],
                datasets: [{
                    data: BIAYA_VALUES.length ? BIAYA_VALUES : [1],
                    backgroundColor: ['#f59e0b', '#26476f', '#10b981', '#ef4444', '#7c3aed', '#0284c7', '#ec4899'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 10, boxHeight: 10, padding: 14, usePointStyle: true, pointStyle: 'circle', font: { size: 11, weight: '600' }, color: '#334155' },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: { label: ctx => (ctx.label || '') + ': ' + formatRupiah(ctx.parsed) },
                    },
                },
            },
        });
    }

    // =========================================================================
    // 6. CHART DISTRIBUSI KATEGORI ITEM (LEGEND SAMPING PROPORSIONAL)
    // =========================================================================
    const elKat = document.getElementById('chartKategori');
    if (elKat) {
        chartInstances.kat = new Chart(elKat.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: KATEGORI_LABELS,
                datasets: [{
                    data: KATEGORI_COUNTS,
                    backgroundColor: ['#26476f', '#10b981', '#f59e0b', '#dc2626', '#7c3aed', '#0284c7', '#ec4899', '#06b6d4'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 10, boxHeight: 10, padding: 14, usePointStyle: true, pointStyle: 'circle', font: { size: 11, weight: '600' }, color: '#334155' },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: { label: ctx => (ctx.label || '') + ': ' + ctx.parsed + ' SKU' },
                    },
                },
            },
        });
    }

    const STOK_FC_DATA    = @json($chartStokForecastData);
    const TOP_RESTOCK     = @json($topRestockChartData);

    // =========================================================================
    // 5. CHART PERAMALAN STOK TIME-SERIES (BARANG KELUAR & STOK AKHIR + HOLT DES)
    // =========================================================================
    const elStokTs = document.getElementById('chartPeramalanStokTimeSeries');
    if (elStokTs && window.Chart) {
        chartInstances.stokTimeSeries = new Chart(elStokTs.getContext('2d'), {
            type: 'line',
            data: {
                labels: STOK_FC_DATA.labels,
                datasets: [
                    {
                        label: 'Barang Keluar Aktual (Unit)',
                        data: STOK_FC_DATA.actual_keluar,
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.1)',
                        borderWidth: 2.5,
                        tension: 0.3,
                        fill: true,
                        pointRadius: 4,
                    },
                    {
                        label: 'Prediksi Barang Keluar (Holt DES)',
                        data: STOK_FC_DATA.pred_keluar,
                        borderColor: '#7c3aed',
                        borderDash: [6, 4],
                        borderWidth: 2.5,
                        tension: 0.3,
                        fill: false,
                        pointRadius: 4,
                    },
                    {
                        label: 'Stok Akhir Aktual (Unit)',
                        data: STOK_FC_DATA.actual_stok_akhir,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.08)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false,
                        pointRadius: 3.5,
                    },
                    {
                        label: 'Prediksi Stok Akhir (Holt DES)',
                        data: STOK_FC_DATA.pred_stok_akhir,
                        borderColor: '#10b981',
                        borderDash: [4, 4],
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false,
                        pointRadius: 3.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12, font: { size: 11, weight: '600' } } },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.parsed.y !== null ? ctx.dataset.label + ': ' + ctx.parsed.y.toLocaleString('id-ID') + ' unit' : null,
                        },
                    },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString('id-ID') } },
                },
            },
        });
    }

    // =========================================================================
    // 6. CHART TOP 10 PRIORITAS RESTOCK (STOK AKHIR VS PERAMALAN KEBUTUHAN)
    // =========================================================================
    const elTopRestock = document.getElementById('chartTopRestockStok');
    if (elTopRestock && window.Chart) {
        chartInstances.topRestock = new Chart(elTopRestock.getContext('2d'), {
            type: 'bar',
            data: {
                labels: TOP_RESTOCK.labels,
                datasets: [
                    {
                        label: 'Stok Akhir',
                        data: TOP_RESTOCK.stok_akhir,
                        backgroundColor: '#10b981',
                        borderRadius: 4,
                    },
                    {
                        label: 'Peramalan Kebutuhan',
                        data: TOP_RESTOCK.prediksi_kebutuhan,
                        backgroundColor: '#ef4444',
                        borderRadius: 4,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12, font: { size: 11, weight: '600' } } },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.dataset.label + ': ' + ctx.parsed.x.toLocaleString('id-ID') + ' unit',
                        },
                    },
                },
                scales: {
                    x: { beginAtZero: true, ticks: { callback: v => v.toLocaleString('id-ID') } },
                    y: { ticks: { font: { size: 10 } } },
                },
            },
        });
    }

    // =========================================================================
    // INTERACTIVE TAB SWITCHER (TANPA RELOAD & OTOMATIS RESIZE CHART)
    // =========================================================================
    document.querySelectorAll('[data-dash-target]').forEach(tabBtn => {
        tabBtn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-dash-target');

            const activeTabInput = document.getElementById('activeTabInput');
            if (activeTabInput) activeTabInput.value = targetId;

            // Simpan tab terpilih di URL query parameter tanpa reload
            const url = new URL(window.location.href);
            url.searchParams.set('tab', targetId);
            window.history.replaceState(null, '', url.toString());

            document.querySelectorAll('[data-dash-target]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            document.querySelectorAll('.dash-tab-pane').forEach(pane => {
                if (pane.id === targetId) {
                    pane.classList.remove('d-none');
                } else {
                    pane.classList.add('d-none');
                }
            });

            setTimeout(() => {
                Object.values(chartInstances).forEach(ch => {
                    if (ch && typeof ch.resize === 'function') {
                        ch.resize();
                    }
                });
            }, 30);
        });
    });
});
</script>
@endpush
