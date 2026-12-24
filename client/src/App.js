import React from 'react';
import { Routes, Route } from 'react-router-dom';
import Navbar from './components/Navbar';
import Dashboard from './pages/Dashboard';
import Farms from './pages/Farms';
import FarmDetail from './pages/FarmDetail';
import AddFarm from './pages/AddFarm';
import Crops from './pages/Crops';
import CropDetail from './pages/CropDetail';
import AddCrop from './pages/AddCrop';
import Fields from './pages/Fields';
import AddField from './pages/AddField';
import Analysis from './pages/Analysis';
import Irrigation from './pages/Irrigation';
import Weather from './pages/Weather';

function App() {
  return (
    <div className="min-h-screen bg-gray-50">
      <Navbar />
      <main className="container py-8">
        <Routes>
          <Route path="/" element={<Dashboard />} />
          <Route path="/farms" element={<Farms />} />
          <Route path="/farms/:id" element={<FarmDetail />} />
          <Route path="/farms/add" element={<AddFarm />} />
          <Route path="/crops" element={<Crops />} />
          <Route path="/crops/:id" element={<CropDetail />} />
          <Route path="/crops/add" element={<AddCrop />} />
          <Route path="/fields" element={<Fields />} />
          <Route path="/fields/add" element={<AddField />} />
          <Route path="/analysis" element={<Analysis />} />
          <Route path="/irrigation" element={<Irrigation />} />
          <Route path="/weather" element={<Weather />} />
        </Routes>
      </main>
    </div>
  );
}

export default App;