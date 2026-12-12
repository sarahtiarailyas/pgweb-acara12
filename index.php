<?php
// Koneksi ke database MySQL
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "webgis"; // <-- Sesuaikan jika nama database di phpMyAdmin berbeda

$conn = new mysqli($servername, $username, $password, $dbname);
$data_halte = [];

if (!$conn->connect_error) {
    $sql = "SELECT * FROM halte";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data_halte[] = $row;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WebGIS Sebaran Halte & Batas Administrasi Bandung - Acara 12</title>

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

  <style>
    body, html {
      margin: 0;
      padding: 0;
      font-family: Arial, sans-serif;
      background-color: #f4f6f9;
    }
    #map {
      width: 100%;
      height: 68vh;
      border-bottom: 3px solid #2c3e50;
    }
    .info.legend {
      max-height: 200px;
      overflow-y: auto;
      background: white;
      padding: 6px 10px;
      border-radius: 5px;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
    }
    .popup-table {
      border-collapse: collapse;
      width: 100%;
      font-size: 12px;
      margin-top: 5px;
    }
    .popup-table td {
      padding: 4px 6px;
      border-bottom: 1px solid #ddd;
    }
    .popup-title {
      font-size: 14px;
      font-weight: bold;
      color: #2c3e50;
      border-bottom: 2px solid #3498db;
      padding-bottom: 4px;
    }
    .table-container {
      padding: 16px 24px 30px 24px;
      max-width: 1200px;
      margin: 0 auto;
    }
    .table-container h3 {
      margin: 0 0 10px 0;
      color: #2c3e50;
    }
    .table-container p {
      margin: 0 0 12px 0;
      font-size: 13px;
      color: #555;
    }
    #tabel-halte {
      width: 100%;
      border-collapse: collapse;
      background: white;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      font-size: 13px;
    }
    #tabel-halte th {
      background-color: #2c3e50;
      color: white;
      padding: 10px 12px;
      text-align: left;
    }
    #tabel-halte td {
      padding: 9px 12px;
      border-bottom: 1px solid #e0e0e0;
    }
    #tabel-halte tbody tr {
      cursor: pointer;
      transition: background-color 0.15s;
    }
    #tabel-halte tbody tr:hover {
      background-color: #e8f4fd;
    }
  </style>
</head>
<body>

  <!-- Container Peta -->
  <div id="map"></div>

  <!-- Container Tabel Data Atribut -->
  <div class="table-container">
    <h3>Data Atribut Sebaran Halte Kota Bandung</h3>
    <p>Klik pada salah satu titik di peta atau klik baris pada tabel di bawah untuk melihat detail lokasi halte.</p>
    <table id="tabel-halte">
      <thead>
        <tr>
          <th>No</th>
          <th>Jenis Halte</th>
          <th>Ruas Jalan</th>
          <th>Lokasi</th>
          <th>Latitude</th>
          <th>Longitude</th>
        </tr>
      </thead>
      <tbody id="isi-tabel">
        <?php if (!empty($data_halte)): ?>
          <?php foreach ($data_halte as $index => $h): ?>
            <tr onclick='fokusKeHalte(<?= json_encode($h, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
              <td><?= $index + 1 ?></td>
              <td><?= htmlspecialchars($h['jenis'] ?? '-') ?></td>
              <td><?= htmlspecialchars($h['ruas_jalan'] ?? '-') ?></td>
              <td><?= htmlspecialchars($h['lokasi'] ?? '-') ?></td>
              <td><?= htmlspecialchars($h['latitude'] ?? '-') ?></td>
              <td><?= htmlspecialchars($h['longitude'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" style="text-align:center; color:red;">Data tidak ditemukan atau nama database di baris ke-5 belum sesuai.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Leaflet JS & jQuery -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <!-- Plugin GeoServer -->
  <script src="lib/L.Geoserver.js"></script>

  <script>
    // 1. Inisialisasi peta di wilayah Kota Bandung
    var map = L.map("map").setView([-6.9115 , 107.6191], 12
    );

    // 2. Pilihan Basemap
    var osm = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    });

    var googleStreets = L.tileLayer("https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}", {
      maxZoom: 20,
      subdomains: ["mt0", "mt1", "mt2", "mt3"],
      attribution: "&copy; Google Maps"
    });

    var esriSatelit = L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}", {
      maxZoom: 19,
      attribution: "Tiles &copy; Esri"
    });

    osm.addTo(map);

    // 3. Layer WMS Batas Administrasi Desa Bandung
    var wmsLayerBatas = L.tileLayer.wms("http://localhost:8080/geoserver/wms", {
      layers: "pgweb:desa_bandung",
      format: "image/png",
      transparent: true
    }).addTo(map);

    // Layer WMS Tambahan (misal: Jaringan Jalan Bandung)
var wmsLayerJalan = L.tileLayer.wms("http://localhost:8080/geoserver/wms", {
  layers: "pgweb:jln_bdg", // <-- Ganti dengan nama layer di GeoServer
  format: "image/png",
  transparent: true
}).addTo(map);

    // 4. Layer WMS Titik Halte Bandung
    var wmsLayerHalte = L.tileLayer.wms("http://localhost:8080/geoserver/wms", {
      layers: "pgweb:halte_bandung",
      format: "image/png",
      transparent: true
    }).addTo(map);

    // Fungsi pembuat HTML Popup
    function buatPopupHTML(props) {
      return (
        '<div class="popup-title">Detail Informasi Halte</div>' +
        '<table class="popup-table">' +
        '<tr><td><b>Jenis</b></td><td>: ' + (props.jenis || "-") + '</td></tr>' +
        '<tr><td><b>Ruas Jalan</b></td><td>: ' + (props.ruas_jalan || "-") + '</td></tr>' +
        '<tr><td><b>Lokasi</b></td><td>: ' + (props.lokasi || "-") + '</td></tr>' +
        '<tr><td><b>Koordinat</b></td><td>: ' + props.latitude + ', ' + props.longitude + '</td></tr>' +
        '</table>'
      );
    }

    // 5. Event Klik Baris Tabel -> Zoom & Buka Popup di Peta
    function fokusKeHalte(props) {
      var lat = parseFloat(props.latitude);
      var lng = parseFloat(props.longitude);
      map.setView([lat, lng], 17);
      L.popup()
        .setLatLng([lat, lng])
        .setContent(buatPopupHTML(props))
        .openOn(map);
      window.scrollTo({ top: 0, behavior: "smooth" });
    }

    // 6. Event Klik Titik di Peta -> Buka Popup
    var dataHalteJS = <?= json_encode($data_halte) ?>;
    map.on("click", function (e) {
      var klikLatLng = e.latlng;
      var halteTerdekat = null;
      var jarakMin = Infinity;

      dataHalteJS.forEach(function (h) {
        var hLatLng = L.latLng(parseFloat(h.latitude), parseFloat(h.longitude));
        var jarak = klikLatLng.distanceTo(hLatLng);
        if (jarak < jarakMin) {
          jarakMin = jarak;
          halteTerdekat = h;
        }
      });

      // Jika klik berada dalam radius 150 meter dari titik halte
      if (halteTerdekat && jarakMin <= 150) {
        L.popup()
          .setLatLng([parseFloat(halteTerdekat.latitude), parseFloat(halteTerdekat.longitude)])
          .setContent(buatPopupHTML(halteTerdekat))
          .openOn(map);
      }
    });

    // 7. Legenda Titik Halte & Batas Administrasi di pojok kiri bawah
    // Legenda Gabungan (Halte, Jalan, dan Batas Administrasi) dalam 1 kotak rapi
    var legendaGabungan = L.control({ position: "bottomleft" });

    legendaGabungan.onAdd = function (map) {
      var div = L.DomUtil.create("div", "info legend");
      div.style.maxHeight = "250px";
      div.style.overflowY = "auto";
      div.style.background = "white";
      div.style.padding = "8px 12px";
      div.style.borderRadius = "6px";
      div.style.boxShadow = "0 0 15px rgba(0,0,0,0.2)";
      div.style.fontSize = "12px";

      // Mencegah peta ikut ter-scroll atau ter-klik saat menggeser legenda
      L.DomEvent.disableClickPropagation(div);
      L.DomEvent.disableScrollPropagation(div);

      div.innerHTML =
        "<b style='display:block; margin-bottom:4px; color:#2c3e50;'>Titik Halte Bandung</b>" +
        "<img src='http://localhost:8080/geoserver/wms?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=pgweb:halte_bandung' alt='Legenda Halte'><br><br>" +
        "<b style='display:block; margin-bottom:4px; color:#2c3e50;'>Jaringan Jalan</b>" +
        "<img src='http://localhost:8080/geoserver/wms?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=pgweb:jln_bdg' alt='Legenda Jalan'><br><br>" +
        "<b style='display:block; margin-bottom:4px; color:#2c3e50;'>Batas Administrasi Desa</b>" +
        "<img src='http://localhost:8080/geoserver/wms?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=pgweb:desa_bandung' alt='Legenda Batas'>";

      return div;
    };

    legendaGabungan.addTo(map);

    // 8. Layer Control di pojok kanan atas
    var baseMaps = {
      "OpenStreetMap": osm,
      "Google Street": googleStreets,
      "Citra Satelit (Esri)": esriSatelit
    };

    var overlayMaps = {
      "Batas Administrasi Desa": wmsLayerBatas,
      "Jaringan Jalan": wmsLayerJalan, // <-- Tambahkan baris ini
      "Titik Halte Bandung": wmsLayerHalte
    };

    L.control.layers(baseMaps, overlayMaps).addTo(map);
  </script>

</body>
</html>