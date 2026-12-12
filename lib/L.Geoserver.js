L.TileLayer.BetterWMS = L.TileLayer.WMS.extend({
  onAdd: function (map) {
    L.TileLayer.WMS.prototype.onAdd.call(this, map);
    map.on("click", this.getFeatureInfo, this);
  },
  onRemove: function (map) {
    L.TileLayer.WMS.prototype.onRemove.call(this, map);
    map.off("click", this.getFeatureInfo, this);
  },
  getFeatureInfo: function (evt) {
    var url = this.getFeatureInfoUrl(evt.latlng),
      showResults = L.Util.bind(this.showGetFeatureInfo, this);
    $.ajax({
      url: url,
      success: function (data, status, xhr) {
        var err = typeof data === "string" ? null : data;
        showResults(err, evt.latlng, data);
      },
      error: function (xhr, status, error) {
        showResults(error);
      },
    });
  },
  getFeatureInfoUrl: function (latlng) {
    var point = this._map.latLngToContainerPoint(latlng, this._map.getZoom()),
      size = this._map.getSize(),
      params = {
        request: "GetFeatureInfo",
        service: "WMS",
        srs: "EPSG:4326",
        styles: this.options.styles,
        transparent: this.options.transparent,
        version: this.options.version,
        format: this.options.format,
        bbox: this._map.getBounds().toBBoxString(),
        height: size.y,
        width: size.x,
        layers: this.options.layers,
        query_layers: this.options.layers,
        info_format: "text/html",
      };
    params[params.version === "1.3.0" ? "i" : "x"] = Math.round(point.x);
    params[params.version === "1.3.0" ? "j" : "y"] = Math.round(point.y);
    return this._url + L.Util.getParamString(params, this._url, true);
  },
  showGetFeatureInfo: function (err, latlng, content) {
    if (err) {
      console.log(err);
      return;
    }
    L.popup({ maxWidth: 800 })
      .setLatLng(latlng)
      .setContent(content)
      .openOn(this._map);
  },
});

L.Geoserver = {
  wms: function (wmsLayerUrl, options) {
    var defaultOptions = {
      layers: "",
      format: "image/png",
      transparent: true,
      version: "1.1.0",
      attribution: "GeoServer WMS",
    };
    var mergedOptions = L.Util.extend(defaultOptions, options);
    return new L.TileLayer.BetterWMS(wmsLayerUrl, mergedOptions);
  },
  legend: function (wmsLayerUrl, options) {
    var legendControl = L.control({ position: "bottomleft" });
    legendControl.onAdd = function (map) {
      var div = L.DomUtil.create("div", "info legend");
      div.style.backgroundColor = "white";
      div.style.padding = "6px 8px";
      div.style.borderRadius = "4px";
      div.style.boxShadow = "0 0 15px rgba(0,0,0,0.2)";
      var legendUrl =
        wmsLayerUrl +
        "?REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=" +
        options.layers;
      div.innerHTML = '<img src="' + legendUrl + '" alt="Legend">';
      return div;
    };
    return legendControl;
  },
};