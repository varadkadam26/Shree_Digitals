const asyncHandler = require('express-async-handler');
const Field = require('../models/Field');
const Farm = require('../models/Farm');

// @desc    Get all fields
// @route   GET /api/fields
// @access  Public
const getFields = asyncHandler(async (req, res) => {
  const fields = await Field.find()
    .populate('farm', 'name location')
    .sort({ createdAt: -1 });

  res.json({
    count: fields.length,
    fields
  });
});

// @desc    Get single field
// @route   GET /api/fields/:id
// @access  Public
const getFieldById = asyncHandler(async (req, res) => {
  const field = await Field.findById(req.params.id)
    .populate('farm', 'name location area');

  if (!field) {
    res.status(404);
    throw new Error('Field not found');
  }

  res.json(field);
});

// @desc    Create field
// @route   POST /api/fields
// @access  Public
const createField = asyncHandler(async (req, res) => {
  const field = await Field.create(req.body);

  // Update farm with field reference
  if (req.body.farm) {
    await Farm.findByIdAndUpdate(req.body.farm, {
      $push: { fields: field._id }
    }, { runValidators: false });
  }

  res.status(201).json(field);
});

// @desc    Update field
// @route   PUT /api/fields/:id
// @access  Public
const updateField = asyncHandler(async (req, res) => {
  const field = await Field.findById(req.params.id);

  if (!field) {
    res.status(404);
    throw new Error('Field not found');
  }

  const updatedField = await Field.findByIdAndUpdate(
    req.params.id,
    req.body,
    { new: true, runValidators: true }
  );

  res.json(updatedField);
});

// @desc    Delete field
// @route   DELETE /api/fields/:id
// @access  Public
const deleteField = asyncHandler(async (req, res) => {
  const field = await Field.findById(req.params.id);

  if (!field) {
    res.status(404);
    throw new Error('Field not found');
  }

  await field.deleteOne();
  res.json({ message: 'Field removed' });
});

// @desc    Get field statistics
// @route   GET /api/fields/stats
// @access  Public
const getFieldStats = asyncHandler(async (req, res) => {
  const totalFields = await Field.countDocuments();
  const availableFields = await Field.countDocuments({ status: 'available' });
  const plantedFields = await Field.countDocuments({ status: 'planted' });
  const totalFieldArea = await Field.aggregate([
    { $group: { _id: null, total: { $sum: '$area' } } }
  ]);

  // Group by status
  const fieldsByStatus = await Field.aggregate([
    { $group: { _id: '$status', count: { $sum: 1 } } }
  ]);

  // Group by irrigation type
  const fieldsByIrrigation = await Field.aggregate([
    { $group: { _id: '$irrigationType', count: { $sum: 1 } } }
  ]);

  res.json({
    totalFields,
    availableFields,
    plantedFields,
    totalFieldArea: totalFieldArea[0]?.total || 0,
    fieldsByStatus,
    fieldsByIrrigation
  });
});

// @desc    Get field suitability recommendations
// @route   GET /api/fields/:id/suitability
// @access  Public
const getFieldSuitability = asyncHandler(async (req, res) => {
  const field = await Field.findById(req.params.id)
    .populate('farm', 'name location');

  if (!field) {
    res.status(404);
    throw new Error('Field not found');
  }

  const suitability = {
    fieldId: field._id,
    fieldName: field.name,
    farm: field.farm?.name || 'Unknown',
    recommendedCrops: [],
    unsuitableCrops: [],
    soilScore: 0,
    overallScore: 0
  };

  // Simple suitability scoring based on soil type and drainage
  const soilScores = {
    loamy: { score: 10, crops: ['wheat', 'corn', 'soybeans', 'rice', 'cotton'] },
    clay: { score: 7, crops: ['wheat', 'soybeans', 'cotton'] },
    sandy: { score: 6, crops: ['potatoes', 'carrots', 'lettuce', 'watermelon'] },
    silty: { score: 8, crops: ['wheat', 'corn', 'rice', 'soybeans'] },
    peaty: { score: 5, crops: ['potatoes', 'cabbage', 'berries'] },
    chalky: { score: 4, crops: ['cabbage', 'spinach', 'beets'] }
  };

  const fieldSoil = soilScores[field.soilType] || soilScores.loamy;
  suitability.recommendedCrops = fieldSoil.crops;
  suitability.soilScore = fieldSoil.score;

  // Adjust for drainage
  if (field.drainage === 'poor') {
    suitability.overallScore = Math.max(1, suitability.soilScore - 3);
    suitability.unsuitableCrops = ['rice', 'water-loving plants'];
  } else if (field.drainage === 'excellent') {
    suitability.overallScore = Math.min(10, suitability.soilScore + 1);
  } else {
    suitability.overallScore = suitability.soilScore;
  }

  // Adjust for irrigation type
  if (field.irrigationType === 'drip' && field.soilType === 'sandy') {
    suitability.recommendedCrops.push('vegetables', 'fruits');
  }

  res.json(suitability);
});

module.exports = {
  getFields,
  getFieldById,
  createField,
  updateField,
  deleteField,
  getFieldStats,
  getFieldSuitability
};