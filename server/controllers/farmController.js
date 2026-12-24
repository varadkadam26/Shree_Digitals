const asyncHandler = require('express-async-handler');
const Farm = require('../models/Farm');

// @desc    Get all farms
// @route   GET /api/farms
// @access  Public
const getFarms = asyncHandler(async (req, res) => {
  const farms = await Farm.find().populate('owner', 'name email');
  res.json({
    count: farms.length,
    farms
  });
});

// @desc    Get single farm
// @route   GET /api/farms/:id
// @access  Public
const getFarmById = asyncHandler(async (req, res) => {
  const farm = await Farm.findById(req.params.id)
    .populate('owner', 'name email')
    .populate({
      path: 'fields',
      populate: { path: 'crops' }
    });

  if (!farm) {
    res.status(404);
    throw new Error('Farm not found');
  }

  res.json(farm);
});

// @desc    Create farm
// @route   POST /api/farms
// @access  Public
const createFarm = asyncHandler(async (req, res) => {
  const { name, location, address, area, areaUnit, soilType, description, coordinates, status } = req.body;

  const farm = await Farm.create({
    name,
    location,
    address,
    area,
    areaUnit: areaUnit || 'acres',
    soilType,
    description,
    coordinates: coordinates || {},
    status: status || 'active',
    owner: req.user?.id
  });

  res.status(201).json(farm);
});

// @desc    Update farm
// @route   PUT /api/farms/:id
// @access  Public
const updateFarm = asyncHandler(async (req, res) => {
  const farm = await Farm.findById(req.params.id);

  if (!farm) {
    res.status(404);
    throw new Error('Farm not found');
  }

  const updatedFarm = await Farm.findByIdAndUpdate(
    req.params.id,
    req.body,
    { new: true, runValidators: true }
  );

  res.json(updatedFarm);
});

// @desc    Delete farm
// @route   DELETE /api/farms/:id
// @access  Public
const deleteFarm = asyncHandler(async (req, res) => {
  const farm = await Farm.findById(req.params.id);

  if (!farm) {
    res.status(404);
    throw new Error('Farm not found');
  }

  await farm.deleteOne();
  res.json({ message: 'Farm removed' });
});

// @desc    Get farm statistics
// @route   GET /api/farms/stats
// @access  Public
const getFarmStats = asyncHandler(async (req, res) => {
  const totalFarms = await Farm.countDocuments();
  const activeFarms = await Farm.countDocuments({ status: 'active' });
  const totalArea = await Farm.aggregate([
    { $match: {} },
    { $group: { _id: null, total: { $sum: '$area' } } }
  ]);

  res.json({
    totalFarms,
    activeFarms,
    totalArea: totalArea[0]?.total || 0
  });
});

module.exports = {
  getFarms,
  getFarmById,
  createFarm,
  updateFarm,
  deleteFarm,
  getFarmStats
};