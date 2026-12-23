<section class="panel gap-top" aria-labelledby="indihome-provisioning-title">
    <div class="panel-head dashboard-table-heading">
        <h2 id="indihome-provisioning-title">Saldo Survey &amp; PI TSEL AREA 3 Jawa Bali</h2>
    </div>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="indihome-provisioning-title">
        <table class="indihome-checkpoint provisioning-table">
            <colgroup span="2"></colgroup>
            <colgroup span="4"></colgroup>
            <colgroup span="5"></colgroup>
            <colgroup></colgroup>
            <thead>
                <tr>
                    <th scope="col" rowspan="2">Region</th>
                    <th scope="col" rowspan="2">Branch</th>
                    <th scope="colgroup" colspan="4" class="checkpoint-label">PI_LATE</th>
                    <th scope="colgroup" colspan="5" class="provisioning-issued">PROVISIONING_ISSUED</th>
                    <th scope="col" rowspan="2">Grand Total</th>
                </tr>
                <tr>
                    <th scope="col" class="provisioning-late">1–3 Hari</th>
                    <th scope="col" class="provisioning-late">4–7 Hari</th>
                    <th scope="col" class="provisioning-late">8–14 Hari</th>
                    <th scope="col" class="provisioning-late">15+ Hari</th>
                    <th scope="col" class="provisioning-late">Late</th>
                    <th scope="col" class="checkpoint-re">HI</th>
                    <th scope="col" class="checkpoint-ps">H+1</th>
                    <th scope="col" class="checkpoint-ods">H+2</th>
                    <th scope="col">H+&gt;3</th>
                </tr>
            </thead>
            @foreach($provisioning['regions'] as $region => $branches)
                <tbody>
                    @foreach($branches as $branch => $metrics)
                        <tr>
                            @if($loop->first)
                                <th class="checkpoint-region" scope="rowgroup" rowspan="{{ count($branches) }}">{{ $region }}</th>
                            @endif
                            <th scope="row">{{ $branch }}</th>
                            @foreach($metrics as $metric => $value)
                                <td @class(['provisioning-late' => $metric === 'late', 'provisioning-total' => $metric === 'grand'])>
                                    @include('area.indihome-order-link', [
                                        'formatted' => number_format($value, 0, ',', '.'),
                                        'orderScope' => ['region' => $region, 'branch' => $branch, 'as_of' => $provisioning['cutoff']->format('Y-m-d H:i:s')],
                                        'scopeLabel' => $branch,
                                    ])
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
            <tfoot>
                <tr class="checkpoint-total">
                    <th scope="row" colspan="2" class="checkpoint-label">Total Area 3</th>
                    @foreach($provisioning['total'] as $metric => $value)
                        <td @class([
                            'provisioning-late' => in_array($metric, ['1_3', '4_7', '8_14', '15_plus', 'late'], true),
                            'checkpoint-re' => $metric === 'hi', 'checkpoint-ps' => $metric === 'h1',
                            'checkpoint-ods' => $metric === 'h2', 'provisioning-total' => $metric === 'grand',
                        ])>
                            @include('area.indihome-order-link', [
                                'formatted' => number_format($value, 0, ',', '.'),
                                'orderScope' => ['as_of' => $provisioning['cutoff']->format('Y-m-d H:i:s')],
                                'scopeLabel' => 'Area 3 Jawa Bali',
                            ])
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
    <footer class="area-table-note small muted checkpoint-footer">
        <span>Source: Kpro - Fullfilment End State</span>
        <span class="checkpoint-last-sync">Last Sync : @if($lastSync)<time datetime="{{ $lastSync->toIso8601String() }}">{{ $lastSync->format('d/m/Y H:i') }} WIB</time>@else Belum tersedia @endif</span>
    </footer>
</section>
