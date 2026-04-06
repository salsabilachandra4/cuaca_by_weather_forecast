<!DOCTYPE html>
<html>
<head>
    <title>Cuaca by Weather Forecast</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(to right, #74ebd5, #ACB6E5); text-align: center; margin:0; padding:0; }
        .container { max-width:800px; margin:50px auto; background:white; padding:30px; border-radius:15px; box-shadow:0 10px 25px rgba(0,0,0,0.2);}
        h1 { margin-bottom:20px;}
        input { padding:10px; width:60%; border-radius:8px; border:1px solid #ccc;}
        button { padding:10px 20px; border:none; background:#4facfe; color:white; border-radius:8px; cursor:pointer;}
        button:hover { background:#00c6ff;}
        .error { color:red; margin-top:10px; }
        .hasil { margin-top:20px; padding:15px; background:#f1f5ff; border-radius:10px; }
        .forecast { margin-top:30px; overflow-x:auto; white-space: nowrap; padding-bottom:10px;}
        .card { display:inline-block; background:#ffffff; border-radius:12px; padding:15px; margin:8px; width:120px; box-shadow:0 4px 10px rgba(0,0,0,0.1); transition: transform 0.2s; vertical-align:top;}
        .card:hover { transform: scale(1.05); }
        canvas { max-width:100%; margin-top:20px;}
    </style>
</head>
<body>
<div class="container">
    <h1>🌤️ Cek Cuaca</h1>
    <form method="POST" action="/cek-cuaca">
        @csrf
        <input type="text" name="kota" placeholder="Masukkan kota..." required>
        <button type="submit">Cek</button>
    </form>

    @if(!empty($error))
        <p class="error">{{ $error }}</p>
    @endif

    @if(!empty($kota))
        <div class="hasil">
            <h2>{{ $kota }}</h2>
            <p style="font-size:24px;"><b>{{ $suhu }}°C</b></p>
            <p>{{ ucfirst($cuaca) }}</p>
        </div>

        @if(!empty($labels))
            <canvas id="chartCuaca"></canvas>
            <script>
                const labels = @json($labels);
                const dataSuhu = @json($temps);
                const ctx = document.getElementById('chartCuaca').getContext('2d');
                new Chart(ctx, {
                    type:'line',
                    data: {
                        labels:labels,
                        datasets:[{
                            label:'Suhu (°C)',
                            data:dataSuhu,
                            borderColor:'#4facfe',
                            backgroundColor:'rgba(79,172,254,0.2)',
                            tension:0.4,
                            fill:true
                        }]
                    }
                });
            </script>
        @endif

        @if(!empty($hourlyForecast))
            <div class="forecast">
                <h3>Hourly Forecast (24 jam)</h3>
                @foreach($hourlyForecast as $item)
                    <div class="card">
                        <p><b>{{ $item['time'] }}</b></p>
                        <p>{{ $item['temp'] }}°C</p>
                        <p>{{ ucfirst($item['desc']) }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
</body>
</html>
