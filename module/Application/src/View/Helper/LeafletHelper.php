<?php
/*
 * Helper -- Leaflet (Get Leaflet Map)
 * chophel@athang.com
 */
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Interop\Container\ContainerInterface;

class LeafletHelper extends AbstractHelper
{
	private $_container;
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
	
	public function __invoke($map_id, $districts, $locations, $basePath, $highlightDistrictIds = array(), ...$unused)
	{
		$highlightDistrictIds = (is_array($highlightDistrictIds)) ? array_values(array_unique($highlightDistrictIds)) : array();
		$districtFeatures = array();
		foreach($districts as $District):
			$coordinateRaw = isset($District['coordinates']) ? trim((string)$District['coordinates']) : '';
			if($coordinateRaw === ''):
				continue;
			endif;

			$coordinateData = json_decode($coordinateRaw, true);
			if(!is_array($coordinateData)):
				// Fallback for legacy rows stored with single quotes.
				$coordinateData = json_decode(str_replace("'", '"', $coordinateRaw), true);
			endif;
			if(!is_array($coordinateData)):
				continue;
			endif;

			$geometryType = 'Polygon';
			$geometryCoordinates = $coordinateData;
			if(isset($coordinateData['type']) && isset($coordinateData['coordinates']) && is_array($coordinateData['coordinates'])):
				$geometryType = (string)$coordinateData['type'];
				$geometryCoordinates = $coordinateData['coordinates'];
			endif;

			$districtFeatures[] = array(
				'type' => 'Feature',
				'properties' => array(
					'id' => isset($District['id']) ? (string)$District['id'] : '',
					'dName' => ucfirst(strtolower((string)$District['district'])),
					'status' => (string)$District['status'],
				),
				'geometry' => array(
					'type' => $geometryType,
					'coordinates' => $geometryCoordinates,
				),
			);
		endforeach;
		$districtList = json_encode($districtFeatures, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$highlightDistrictList = json_encode($highlightDistrictIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

		$locationList = '';
		$markerList = '';
		$marker = 1; foreach($locations as $Location):
			$coordinateRaw = isset($Location['coordinates']) ? trim((string)$Location['coordinates']) : '';
			if($coordinateRaw === ''):
				continue;
			endif;

			preg_match_all('/-?\d+(?:\.\d+)?/', $coordinateRaw, $matches);
			$coords = isset($matches[0]) ? $matches[0] : array();
			if(sizeof($coords) < 2):
				continue;
			endif;

			$lat = (float)$coords[0];
			$lng = (float)$coords[1];
			if(abs($lat) > 90 && abs($lng) <= 90):
				$tmp = $lat;
				$lat = $lng;
				$lng = $tmp;
			endif;
			if(abs($lat) > 90 || abs($lng) > 180):
				continue;
			endif;

			switch($Location['location_type']):
				case 1: $Icon = 'blueIcon'; break;
				case 2: $Icon = 'orangeIcon'; break;
				case 3: $Icon = 'yellowIcon'; break;
				case 4: $Icon = 'violetIcon'; break;
				default: $Icon = 'blueIcon'; break;
			endswitch;
			$locationName = isset($Location['location']) ? addslashes((string)$Location['location']) : 'Unknown';
			$locationCode = isset($Location['location_code']) ? addslashes((string)$Location['location_code']) : '';
			$locationList .= "var marker".$marker." = L.marker([".$lat.",".$lng."], {icon: ".$Icon."}).bindPopup('<table><tr><th>Location : </th><td>".$locationName."</td></tr><tr><th>Code: </th><td>".$locationCode."</td></tr></table>');";
			$markerList .= 'marker'.$marker++.",";
		endforeach;
		
		$overlayMaps = "var overlayMaps = {'Location': Locations,};";
		$options = "var options = {center: [27.477173, 90.422339],zoomSnap: 0.2,zoom: 7.6,layers: [googleStreets, Locations],fullscreenControl: true,};";
		
			echo <<<EOF
		<script>
			var Districts = $districtList;
			var HighlightDistrictIds = $highlightDistrictList;
			
			var googleSatellite = L.tileLayer('https://{s}.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',{
				maxZoom: 35,
				minZoom: 6,
				subdomains:['mt0','mt1','mt2','mt3'],
				attribution: '&copy; Google Satellite'
			});
			var googleStreets = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',{
				maxZoom: 35,
				minZoom: 6,
				subdomains:['mt0','mt1','mt2','mt3'],
				attribution: '&copy; Google Streets'
			});
			var googleHybrid = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}',{
				maxZoom: 35,
				minZoom: 6,
				subdomains:['mt0','mt1','mt2','mt3'],
				attribution: '&copy; Google Hybrid'
			});
			var googleTerrain = L.tileLayer('https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}',{
				maxZoom: 35,
				minZoom: 6,
				subdomains:['mt0','mt1','mt2','mt3'],
				attribution: '&copy; Google Terrain'
			});
			var baseMaps = {
				"Google Satellite": googleSatellite,
				"Google Street": googleStreets,
				"Google Hybrid": googleHybrid,
				"Google Terrain": googleTerrain,
			};

			var LeafIcon = L.Icon.extend({
				options: {
					shadowUrl: "$basePath/leaflet/images/marker-shadow.png",
					iconSize: [25, 41],
					iconAnchor: [12, 41],
					popupAnchor: [1, -34],
					shadowSize: [41, 41]
				}
			});

			var blueIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-blue.png"}),
				goldIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-gold.png"}),
				redIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-red.png"}),
				greenIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-green.png"}),
				orangeIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-orange.png"}),
				yellowIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-yellow.png"}),
				violetIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-violet.png"}),
				greyIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-grey.png"}),
				blackIcon = new LeafIcon({iconUrl: "$basePath/leaflet/images/marker-icon-2x-black.png"});

			$locationList
			var Locations = L.layerGroup([$markerList]);
			
			$overlayMaps
			
			$options
			
			var $map_id = L.map('$map_id', options);
			L.control.layers(baseMaps, overlayMaps).addTo($map_id);

			var districtLayer = L.geoJSON(Districts, {
				onEachFeature: function (feature, layer) {
					layer.bindTooltip(feature.properties.dName, {permanent: true, direction: 'center', className: 'leaflet-tooltip-own'});
					layer.on({
						mouseover: function (e) {
							e.target.setStyle({weight: 3, fillOpacity: 0.38});
						},
						mouseout: function (e) {
							districtLayer.resetStyle(e.target);
						}
					});
				},
				style: function(feature) {
					var districtId = String((feature.properties && feature.properties.id) ? feature.properties.id : '');
					var isHighlighted = Array.isArray(HighlightDistrictIds) && HighlightDistrictIds.map(String).indexOf(districtId) !== -1;
					if (isHighlighted) {
						return {color: "#ffcc00", weight: 4, opacity: 1, fillColor: "#ffd84d", fillOpacity: 0.60};
					}
					switch (feature.properties.status) {
						case '1': return {color: "#b71c1c", weight: 2, opacity: 1, fillColor: "#ff6b6b", fillOpacity: 0.25};
						case '0': return {color: "#0d47a1", weight: 1.2, opacity: 1, fillColor: "#4d8dff", fillOpacity: 0.18};
						default: return {color: "#37474f", weight: 1, opacity: 1, fillColor: "#90a4ae", fillOpacity: 0.12};
					}
				}
			}).addTo($map_id);

			if (districtLayer.getLayers().length > 0) {
				$map_id.fitBounds(districtLayer.getBounds(), {padding: [12, 12]});
			}
		</script>
		EOF;
	}
}