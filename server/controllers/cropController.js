const asyncHandler = require('express-async-handler');
const Crop = require('../models/Crop');
const Farm = require('../models/Farm');

// Generate AI recommendation based on crop data
const generateAIRecommendations = (crop) => {
  const recommendations = {
    risks: [],
    suggestions: [],
    waterNeeds: 'moderate',
    harvestPrediction: ''
  };

  // Check planting status
  if (!crop.plantingDate) {
    recommendations.risks.push('Planting date not set - delayed planting may reduce yield');
    recommendations.suggestions.push('Set planting date based on optimal season');
  }

  // Check growth stage
  if (crop.growthStage === 'seedling') {
    recommendations.suggestions.push('Apply starter fertilizer to boost early growth');
    recommendations.waterNeeds = 'frequent - keep soil moist';
  }

  if (crop.growthStage === 'flowering') {
    recommendations.risks.push('Flowering stage requires consistent water');
    recommendations.suggestions.push('Avoid pesticide application during bloom to protect pollinators');
    recommendations.waterNeeds = 'critical - maintain consistent moisture';
  }

  if (crop.growthStage === 'fruiting') {
    recommendations.suggestions.push('Consider fruit thinning to enhance quality');
    recommendations.waterNeeds = 'moderate - maintain irrigation schedule';
  }

  // Check soil requirements
  if (crop.soilRequirements) {
    if (crop.soilRequirements.phMin && crop.soilRequirements.phMax) {
      recommendations.suggestions.push(`Maintain soil pH between ${crop.soilRequirements.phMin} and ${crop.soilRequirements.phMax}`);
    }
    if (crop.soilRequirements.temperatureMin && crop.soilRequirements.temperatureMax) {
      recommendations.suggestions.push(`Optimal temperature: ${crop.soilRequirements.temperatureMin}°C - ${crop.soilRequirements.temperatureMax}°C`);
    }
  }

  // Harvest prediction
  if (crop.expectedHarvestDate) {
    const now = new Date();
    const harvest = new Date(crop.expectedHarvestDate);
    const daysUntil = Math.ceil((harvest - now) / (1000 * 60 * 60 * 24));

    if (daysUntil <= 0) {
      recommendations.harvestPrediction = 'Harvest is due or overdue - check field readiness';
    } else {
      recommendations.harvestPrediction = `Harvest in approximately ${daysUntil} days`;
    }
  }

  return recommendations;
};

// @desc    Get all crops
// @route   GET /api/crops
// @access  Public
const getCrops = asyncHandler(async (req, res) => {
  const crops = await Crop.find()
    .populate('farm', 'name location')
    .populate('field', 'name area')
    .sort({ createdAt: -1 });

  res.json({
    count: crops.length,
    crops
  });
});

// @desc    Get single crop
// @route   GET /api/crops/:id
// @access  Public
const getCropById = asyncHandler(async (req, res) => {
  const crop = await Crop.findById(req.params.id)
    .populate('farm', 'name location area')
    .populate('field', 'name area soilType');

  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  // Add AI recommendations
  crop.aiRecommendations = generateAIRecommendations(crop);

  res.json(crop);
});

// @desc    Create crop
// @route   POST /api/crops
// @access  Public
const createCrop = asyncHandler(async (req, res) => {
  const crop = await Crop.create(req.body);

  // Update field status
  if (req.body.field) {
    await Farm.findByIdAndUpdate(req.body.farm, {
      $push: { fields: req.body.field }
    }, { runValidators: false });
  }

  res.status(201).json(crop);
});

// @desc    Update crop
// @route   PUT /api/crops/:id
// @access  Public
const updateCrop = asyncHandler(async (req, res) => {
  const crop = await Crop.findById(req.params.id);

  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  const updatedCrop = await Crop.findByIdAndUpdate(
    req.params.id,
    req.body,
    { new: true, runValidators: true }
  );

  // Add AI recommendations
  updatedCrop.aiRecommendations = generateAIRecommendations(updatedCrop);

  res.json(updatedCrop);
});

// @desc    Delete crop
// @route   DELETE /api/crops/:id
// @access  Public
const deleteCrop = asyncHandler(async (req, res) => {
  const crop = await Crop.findById(req.params.id);

  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  await crop.deleteOne();
  res.json({ message: 'Crop removed' });
});

// @desc    Get crop statistics
// @route   GET /api/crops/stats
// @access  Public
const getCropStats = asyncHandler(async (req, res) => {
  const totalCrops = await Crop.countDocuments();
  const activeCrops = await Crop.countDocuments({ status: 'active' });
  const completedCrops = await Crop.countDocuments({ status: 'completed' });

  // Group by crop type
  const cropsByCropType = await Crop.aggregate([
    { $group: { _id: '$name', count: { $sum: 1 } } },
    { $sort: { count: -1 } }
  ]);

  // Group by growth stage
  const cropsByStage = await Crop.aggregate([
    { $group: { _id: '$growthStage', count: { $sum: 1 } } }
  ]);

  res.json({
    totalCrops,
    activeCrops,
    completedCrops,
    cropsByType: cropsByCropType,
    cropsByGrowthStage: cropsByStage
  });
});

// @desc    Get AI recommendations for all crops
// @route   GET /api/crops/ai-recommendations
// @access  Public
const getAIRecommendations = asyncHandler(async (req, res) => {
  const crops = await Crop.find({ status: 'active' })
    .populate('farm', 'name')
    .populate('field', 'name');

  const recommendations = crops.map(crop => ({
    id: crop._id,
    name: crop.name,
    farm: crop.farm ? crop.farm.name : 'Unknown',
    field: crop.field ? crop.field.name : 'No field assigned',
    growthStage: crop.growthStage,
    recommendations: generateAIRecommendations(crop)
  }));

  res.json(recommendations);
});

module.exports = {
  getCrops,
  getCropById,
  createCrop,
  updateCrop,
  deleteCrop,
  getCropStats,
  getAIRecommendations
};