const asyncHandler = require('express-async-handler');
const Crop = require('../models/Crop');

// @desc    Get irrigation schedules
// @route   GET /api/irrigation
// @access  Public
const getIrrigationSchedules = asyncHandler(async (req, res) => {
  const crops = await Crop.find({ status: 'active' })
    .populate('farm', 'name')
    .populate('field', 'name');

  const schedules = crops.filter(crop => crop.irrigationSchedule).map(crop => ({
    id: crop._id,
    cropName: crop.name,
    farm: crop.farm?.name || 'Unknown',
    field: crop.field?.name || 'Unknown',
    schedule: crop.irrigationSchedule,
    growthStage: crop.growthStage,
    waterNeeds: calculateWaterNeeds(crop)
  }));

  res.json({
    count: schedules.length,
    schedules
  });
});

// Calculate water needs based on crop and conditions
const calculateWaterNeeds = (crop) => {
  const baseNeeds = {
    seedling: { frequency: 'daily', amount: 'light' },
    vegetative: { frequency: 'every 2-3 days', amount: 'moderate' },
    flowering: { frequency: 'daily', amount: 'high' },
    fruiting: { frequency: 'every 2-3 days', amount: 'moderate-high' },
    harvest: { frequency: 'weekly', amount: 'low' }
  };

  return baseNeeds[crop.growthStage] || baseNeeds.vegetative;
};

// @desc    Get irrigation alerts
// @route   GET /api/irrigation/alerts
// @access  Public
const getIrrigationAlerts = asyncHandler(async (req, res) => {
  const crops = await Crop.find({ status: 'active' })
    .populate('farm', 'name')
    .populate('field', 'name');

  const now = new Date();
  const alerts = [];

  crops.forEach(crop => {
    if (!crop.irrigationSchedule) {
      alerts.push({
        type: 'warning',
        cropId: crop._id,
        cropName: crop.name,
        farm: crop.farm?.name || 'Unknown',
        message: 'No irrigation schedule set for this crop'
      });
      return;
    }

    // Calculate days since last irrigation (simulated)
    const daysSinceLastWater = Math.floor(Math.random() * 5); // Simulated

    const waterNeeds = calculateWaterNeeds(crop);

    if (waterNeeds.amount === 'high' && daysSinceLastWater >= 2) {
      alerts.push({
        type: 'critical',
        cropId: crop._id,
        cropName: crop.name,
        farm: crop.farm?.name || 'Unknown',
        field: crop.field?.name || 'Unknown',
        message: `High water needs - ${crop.name} in ${crop.growthStage} stage needs immediate irrigation`,
        recommendedAction: 'Water immediately'
      });
    } else if (waterNeeds.amount === 'moderate' && daysSinceLastWater >= 3) {
      alerts.push({
        type: 'warning',
        cropId: crop._id,
        cropName: crop.name,
        farm: crop.farm?.name || 'Unknown',
        message: `Moderate water needs - schedule irrigation for ${crop.name}`,
        recommendedAction: 'Irrigate within 24 hours'
      });
    } else if (waterNeeds.amount === 'light' && daysSinceLastWater >= 4) {
      alerts.push({
        type: 'info',
        cropId: crop._id,
        cropName: crop.name,
        farm: crop.farm?.name || 'Unknown',
        message: `Light watering needed for ${crop.name}`,
        recommendedAction: 'Water when convenient'
      });
    }
  });

  // Group by type
  const byType = {
    critical: alerts.filter(a => a.type === 'critical'),
    warning: alerts.filter(a => a.type === 'warning'),
    info: alerts.filter(a => a.type === 'info')
  };

  res.json({
    totalAlerts: alerts.length,
    byType,
    alerts,
    lastChecked: now
  });
});

// @desc    Record irrigation event
// @route   POST /api/irrigation/events
// @access  Public
const recordIrrigationEvent = asyncHandler(async (req, res) => {
  const { cropId, date, amount, method, notes } = req.body;

  const crop = await Crop.findById(cropId);
  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  // In a real app, this would store irrigation history
  // For now, we'll just acknowledge receipt
  res.json({
    message: 'Irrigation event recorded',
    event: {
      cropId,
      date: date || new Date(),
      amount,
      method,
      notes
    }
  });
});

// @desc    Get water usage summary
// @route   GET /api/irrigation/summary
// @access  Public
const getWaterUsageSummary = asyncHandler(async (req, res) => {
  const crops = await Crop.find({ status: 'active' })
    .populate('farm', 'name')
    .populate('field', 'name');

  const summary = {
    totalCropsTracked: crops.length,
    totalEstimatedWaterNeed: 0,
    byFarm: {},
    byStage: {},
    alerts: 0
  };

  crops.forEach(crop => {
    const farmName = crop.farm?.name || 'Unknown';
    const waterNeeds = calculateWaterNeeds(crop);

    // Simplified water calculation
    const estimatedDaily = {
      light: 100,
      moderate: 250,
      'moderate-high': 350,
      high: 500
    }[waterNeeds.amount] || 200;

    summary.totalEstimatedWaterNeed += estimatedDaily * 7; // Weekly estimate

    if (!summary.byFarm[farmName]) {
      summary.byFarm[farmName] = { crops: 0, estimatedWeekly: 0 };
    }
    summary.byFarm[farmName].crops++;
    summary.byFarm[farmName].estimatedWeekly += estimatedDaily * 7;

    const stage = crop.growthStage || 'unknown';
    if (!summary.byStage[stage]) {
      summary.byStage[stage] = { count: 0, waterNeed: 0 };
    }
    summary.byStage[stage].count++;
    summary.byStage[stage].waterNeed += estimatedDaily;
  });

  summary.alerts = crops.filter(c => !c.irrigationSchedule).length;

  res.json(summary);
});

module.exports = {
  getIrrigationSchedules,
  getIrrigationAlerts,
  recordIrrigationEvent,
  getWaterUsageSummary
};