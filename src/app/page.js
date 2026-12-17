import AdvancedFreeze from '@/components/AdvancedFreeze'
import Banner from '@/components/Banner'
import CashOnDelivery from '@/components/CashOnDelivery'
import CustomerReview from '@/components/CustomerReview'
import MicroNutrientDensity from '@/components/MicroNutrientDensity'
import SignatureDriedFruits from '@/components/SignatureDriedFruits'
import React from 'react'

const HomePage = () => {
  return (
   <>
   <Banner/>
   <AdvancedFreeze/>
   <SignatureDriedFruits/>
   <MicroNutrientDensity/>
   <CustomerReview/>
   <CashOnDelivery/>
   </>
  )
}

export default HomePage
